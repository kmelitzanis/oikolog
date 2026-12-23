<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BarcodeSkip;
use App\Models\ShoppingList;
use App\Models\ShoppingListItem;
use App\Services\NutritionApiService;
use App\Models\Product;
use App\Models\ProductName;
use App\Services\ProductCatalog;
use App\Services\ShoppingMemory;
use App\Support\Aisles;
use App\Support\QuickEntry;
use App\Support\Units;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ShoppingListController extends Controller
{
    use AuthorizesRequests;

    protected NutritionApiService $nutritionService;

    public function __construct(
        NutritionApiService $nutritionService,
        private ProductCatalog $catalog,
        private ShoppingMemory $memory,
    ) {
        $this->nutritionService = $nutritionService;
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $lists = ShoppingList::visibleTo($user)
            ->with('user:id,name')
            ->withCount([
                'items',
                'items as checked_items_count' => fn ($q) => $q->where('checked', true),
            ])
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            // The first few things still to buy, written on the list's card.
            ->with(['items' => fn ($q) => $q->where('checked', false)->latest()->limit(4)])
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->through(fn (ShoppingList $list) => [
                ...collect($list->toArray())->except(['user', 'items'])->all(),
                'owned' => $list->isOwnedBy($user),
                'owner_name' => $list->user?->name,
                'preview' => $list->items->pluck('name'),
            ]);

        return response()->json($lists);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_shared'   => 'sometimes|boolean',
        ]);

        $validated['user_id'] = $request->user()->id;

        $list = ShoppingList::create($validated);

        return response()->json($list, 201);
    }

    public function show(Request $request, ShoppingList $list): JsonResponse
    {
        $this->authorize('view', $list);

        $list->load('items.product');

        return response()->json([
            ...$list->toArray(),
            'items' => $list->items->map->present()->all(),
            'barcode_skips' => BarcodeSkip::keysFor($request->user()),
        ]);
    }

    /** What this household usually buys, to pick from instead of typing. */
    public function memory(Request $request): JsonResponse
    {
        return response()->json($this->memory->for($request->user()));
    }

    /**
     * Put things on the list with as little as possible: a line of text (one
     * thing or several), a known product, or a barcode.
     *
     * Something already on the list is not written twice. If it was ticked it
     * comes back as needed, if it was pending it stays as it is.
     */
    public function quickAdd(Request $request, ShoppingList $list): JsonResponse
    {
        $this->authorize('update', $list);

        $data = $request->validate([
            'text' => 'nullable|string|max:2000|required_without_all:product_id,barcode',
            'product_id' => 'nullable|integer|exists:products,id',
            'barcode' => ['nullable', 'regex:/^\d{4,20}$/'],
            'quantity' => 'nullable|numeric|min:0.1|max:9999',
        ]);
        $user = $request->user();
        $barcode = $data['barcode'] ?? null;
        $text = trim((string) ($data['text'] ?? ''));

        if (! empty($data['product_id'])) {
            $product = Product::findOrFail($data['product_id']);
            $entries = [[
                'name' => $text !== '' ? $text : $product->name,
                'quantity' => $data['quantity'] ?? null, 'unit' => null, 'product' => $product,
            ]];
        } elseif ($barcode && $text === '') {
            $product = $this->catalog->findOrCreateByBarcode($barcode, $user);
            if (! $product) {
                return response()->json(['message' => __('messages.barcode_unknown_name_it')], 404);
            }
            $name = ProductName::knownTo($user)->firstWhere('product_id', $product->id)?->name;
            $entries = [['name' => $name ?? $product->name, 'quantity' => null, 'unit' => null, 'product' => $product]];
        } else {
            // With a barcode the text is one name, commas and all.
            $entries = array_map(fn ($line) => $this->readEntry($line, $user), $barcode ? [$text] : QuickEntry::split($text));
        }

        $results = [];
        foreach ($entries as $entry) {
            // One at a time per list, so two people adding milk get one milk.
            $results[] = DB::transaction(function () use ($list, $entry, $user) {
                ShoppingList::whereKey($list->id)->lockForUpdate()->first();

                return $this->putOnList($list, $entry, $user);
            });
        }

        if ($barcode && $text !== '' && $results) {
            $this->catalog->attachBarcode($results[0]['item'], $barcode, $user);
        }
        $list->touch();

        return response()->json(['items' => array_map(fn ($r) => [
            'status' => $r['status'], 'item' => $r['item']->present(),
        ], $results)]);
    }

    /** A name the user already knows is taken whole, so "7 Up" is not seven of "Up". */
    private function readEntry(string $line, $user): array
    {
        if ($product = $this->catalog->findByName($line, $user)) {
            return ['name' => $line, 'quantity' => null, 'unit' => null, 'product' => $product];
        }

        $entry = QuickEntry::parse($line);
        $entry['name'] = mb_substr($entry['name'], 0, 255);

        return $entry + ['product' => $this->catalog->findByName($entry['name'], $user)];
    }

    /** @return array{status: 'added'|'back'|'there', item: ShoppingListItem} */
    private function putOnList(ShoppingList $list, array $entry, $user): array
    {
        $key = Product::nameKey($entry['name']);
        $product = $entry['product'];

        $existing = $list->items()->with('product')->get()
            // A pending line first, when the list still has old duplicates.
            ->sortBy('checked')
            ->first(fn (ShoppingListItem $i) => ($product && $i->product_id === $product->id)
                || Product::nameKey($i->name) === $key);

        if ($existing) {
            $wasTicked = $existing->checked;
            if ($wasTicked) {
                $this->catalog->undoPurchase($existing, $existing->checkedThisRound());
            }
            $existing->update(array_filter([
                'quantity' => $entry['quantity'],
                'unit' => $entry['quantity'] ? $entry['unit'] : null,
                'added_by' => $wasTicked ? $user->id : null,
            ]) + ['checked' => false, 'checked_at' => null, 'checked_by' => null]);

            return ['status' => $wasTicked ? 'back' : 'there', 'item' => $existing];
        }

        $unit = $entry['unit'] ?? Units::canonicalOrDefault($product?->unit);
        $last = $product ? $this->memory->lastPrices($user, [$product->id])->get($product->id) : null;

        $item = $list->items()->create([
            'name' => $entry['name'],
            'product_id' => $product?->id,
            'barcode' => $product?->barcode,
            'quantity' => $entry['quantity'] ?? ($entry['unit'] ? 1 : ($product?->default_quantity ?: 1)),
            'unit' => $unit,
            // Only the same unit's price means anything.
            'price' => $last && $last->unit === $unit ? $last->price : null,
            'checked' => false,
            'added_by' => $user->id,
        ]);

        if (! $product) {
            $this->catalog->linkByName($item, $user);
        }

        return ['status' => 'added', 'item' => $item];
    }

    /** Give a line its barcode: everything the code knows is then remembered. */
    public function attachBarcode(Request $request, ShoppingList $list, ShoppingListItem $item): JsonResponse
    {
        $this->authorize('update', $list);
        abort_unless($item->shopping_list_id === $list->id, 422);

        $data = $request->validate(['barcode' => ['required', 'regex:/^\d{4,20}$/']]);
        $known = $this->catalog->attachBarcode($item, $data['barcode'], $request->user());

        return response()->json(['known' => $known, 'item' => $item->present()]);
    }

    public function detachBarcode(Request $request, ShoppingList $list, ShoppingListItem $item): JsonResponse
    {
        $this->authorize('update', $list);
        abort_unless($item->shopping_list_id === $list->id, 422);

        $this->catalog->detachBarcode($item, $request->user());

        return response()->json(['item' => $item->present()]);
    }

    /** Stop (or start again) asking for the barcode of these lines. */
    public function skipBarcodes(Request $request, ShoppingList $list): JsonResponse
    {
        $this->authorize('update', $list);

        $data = $request->validate([
            'items' => 'required|array|max:500',
            'items.*' => 'string',
            'skip' => 'required|boolean',
        ]);
        $user = $request->user();
        $keys = $list->items()->whereIn('id', $data['items'])->get()
            ->map(fn (ShoppingListItem $i) => Product::nameKey($i->name))->unique();

        if ($data['skip']) {
            $keys->each(fn ($key) => BarcodeSkip::firstOrCreate(['user_id' => $user->id, 'name_key' => $key]));
        } else {
            BarcodeSkip::whereIn('user_id', $user->householdIds())->whereIn('name_key', $keys)->delete();
        }

        return response()->json(['barcode_skips' => BarcodeSkip::keysFor($user)]);
    }

    /** Take everything already bought off the list. The purchases stay. */
    public function clearChecked(ShoppingList $list): JsonResponse
    {
        $this->authorize('update', $list);

        return response()->json(['removed' => $list->items()->where('checked', true)->delete()]);
    }

    public function update(Request $request, ShoppingList $list): JsonResponse
    {
        $this->authorize('update', $list);

        $validated = $request->validate([
            'name'        => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'is_completed' => 'boolean',
            'is_shared'    => 'sometimes|boolean',
        ]);

        // Who sees a list is for its owner to say.
        if (array_key_exists('is_shared', $validated) && ! $list->isOwnedBy($request->user())) {
            abort_if($validated['is_shared'] !== $list->is_shared, 403);
        }

        $list->update($validated);

        return response()->json($list);
    }

    public function destroy(Request $request, ShoppingList $list): JsonResponse
    {
        $this->authorize('delete', $list);

        $list->delete();

        return response()->json(null, 204);
    }

    /**
     * Add item to shopping list
     */
    public function addItem(Request $request, ShoppingList $list): JsonResponse
    {
        $this->authorize('update', $list);

        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'quantity' => 'nullable|numeric|min:0.1',
            'unit'     => 'nullable|string|max:50',
            'barcode'  => 'nullable|string|max:50',
            'product_id' => 'nullable|exists:products,id',
        ]);

        $validated['shopping_list_id'] = $list->id;
        $validated['added_by'] = $request->user()->id;
        $validated['quantity'] ??= 1;
        $validated['unit'] ??= 'piece';

        // A barcode identifies a catalogue entry: reuse it, or create it from
        // the API the first time it is seen. Failing that the line stays free
        // text rather than blocking the add.
        if (empty($validated['product_id']) && !empty($validated['barcode'])) {
            $product = $this->catalog->findOrCreateByBarcode($validated['barcode'], $request->user());
            $validated['product_id'] = $product?->id;
        }

        $item = ShoppingListItem::create($validated);

        // Anything typed by hand joins the catalogue too, matched by name so
        // "milk" written twice is one product with one history — that is what
        // makes the suggestions while typing worth anything.
        if (!$item->product_id) {
            $this->catalog->linkByName($item, $request->user());
        }

        return response()->json($item->load('product'), 201);
    }

    /**
     * Update item in shopping list
     */
    public function updateItem(Request $request, ShoppingList $list, ShoppingListItem $item): JsonResponse
    {
        $this->authorize('update', $list);

        if ($item->shopping_list_id !== $list->id) {
            return response()->json(['message' => 'Item does not belong to this list'], 422);
        }

        $validated = $request->validate([
            'name'     => 'sometimes|string|max:255',
            'quantity' => 'nullable|numeric|min:0.1',
            'unit'     => 'nullable|string|max:50',
            'price'    => 'nullable|numeric|min:0|max:99999',
            'note'     => 'nullable|string|max:500',
            'aisle'    => ['nullable', Rule::in(array_keys(Aisles::ALL))],
            'checked'  => 'sometimes|boolean',
        ]);
        $aisle = $validated['aisle'] ?? null;
        unset($validated['aisle']);

        if (array_key_exists('checked', $validated)) {
            $validated['checked_at'] = $validated['checked'] ? now() : null;
            $validated['checked_by'] = $validated['checked'] ? $request->user()->id : null;
        }

        $renamed = isset($validated['name'])
            && Product::nameKey($validated['name']) !== Product::nameKey($item->name);
        $item->update($validated);

        if ($renamed && $item->product?->barcode) {
            $this->catalog->rememberName($item->name, $item->product, $request->user());
        } elseif ($renamed || ($aisle && ! $item->product_id)) {
            $this->catalog->linkByName($item, $request->user());
            $item->load('product');
        }

        // The aisle is a fact about the product, so it holds on every list.
        // Stored only when it differs from the guess, or was stored before.
        if ($aisle && $aisle !== $item->present()['aisle']) {
            $item->product->update(['aisle' => $aisle]);
        }
        $this->catalog->syncPurchase($item);

        return response()->json($item->present());
    }

    /**
     * Remove item from shopping list
     */
    public function removeItem(Request $request, ShoppingList $list, ShoppingListItem $item): JsonResponse
    {
        $this->authorize('update', $list);

        if ($item->shopping_list_id !== $list->id) {
            return response()->json(['message' => 'Item does not belong to this list'], 422);
        }

        $item->delete();

        return response()->json(null, 204);
    }

    /**
     * Toggle item checked status
     */
    public function toggleItem(Request $request, ShoppingList $list, ShoppingListItem $item): JsonResponse
    {
        $this->authorize('update', $list);

        if ($item->shopping_list_id !== $list->id) {
            return response()->json(['message' => 'Item does not belong to this list'], 422);
        }

        $request->validate(['checked' => 'sometimes|boolean']);

        DB::transaction(function () use ($request, $item) {
            $item = ShoppingListItem::whereKey($item->id)->lockForUpdate()->firstOrFail();

            // The page says which way it means. Without that, two people
            // ticking the same thing at once would cancel each other out.
            $checked = $request->has('checked') ? $request->boolean('checked') : ! $item->checked;
            if ($checked === $item->checked) {
                return;
            }

            $sameRound = $item->checkedThisRound();
            $item->update([
                'checked' => $checked,
                // The timestamp is what lets progress describe this trip rather
                // than every tick ever made on the list.
                'checked_at' => $checked ? now() : null,
                'checked_by' => $checked ? $request->user()->id : null,
                // Needed again: whoever says so is the one asking for it.
                ...(! $checked && ! $sameRound ? ['added_by' => $request->user()->id] : []),
            ]);

            // Lines sent over from a recipe have no product yet, and without one
            // the purchase would go unrecorded.
            if ($checked && ! $item->product_id) {
                $this->catalog->linkByName($item, $request->user());
            }

            // Ticking an item is the moment it was bought; un-ticking takes it back.
            $checked
                ? $this->catalog->recordPurchase($item, $request->user())
                : $this->catalog->undoPurchase($item, $sameRound);
        });

        return response()->json($item->fresh('product')->present());
    }

    /**
     * Lookup product by barcode and get nutrition data
     */
    public function lookupBarcode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'barcode' => 'required|string|max:50',
        ]);

        try {
            $data = $this->nutritionService->lookupByBarcode($validated['barcode']);

            if (!$data) {
                return response()->json(['message' => 'Product not found'], 404);
            }

            return response()->json($data);
        } catch (\Throwable $e) {
            // The detail goes to the log, not to the browser.
            report($e);

            return response()->json(['message' => 'Error looking up barcode'], 502);
        }
    }
}
