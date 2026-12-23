<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductName;
use App\Support\Aisles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::forUser($request->user())->orderBy('name');
        if ($search = $request->input('search')) {
            $query->search($search);
        }
        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }
        return response()->json($query->paginate(min(100, max(1, $request->integer('per_page', 50)))));
    }

    /**
     * Type-ahead for the shopping list: the few products whose name starts
     * with, or contains, what has been typed so far.
     *
     * Ordered by how often they have actually been bought, so the milk you buy
     * every week beats the one you tried once.
     */
    public function suggest(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('q'));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        // Compared without accents or case, and `%` typed by hand is a letter.
        $household = $request->user()->householdIds();
        $names = ProductName::knownTo($request->user())->keyBy('product_id');
        $mine = $names->filter(fn ($n) => str_contains($n->name_key, Product::nameKey($term)))->keys();
        // The bare word is not offered next to the product it stands for.
        $replaced = $names->pluck('name_key');

        $products = Product::query()
            ->withCount(['purchases' => fn ($q) => $q->whereIn('purchased_by', $household)])
            ->where(fn ($q) => $q->whereRaw("name_key LIKE ? ESCAPE '!'", ['%' . $this->escapeLike($term) . '%'])->orWhereIn('id', $mine))
            ->where(fn ($q) => $q->whereNotNull('barcode')->orWhereNotIn('name_key', $replaced))
            // Prefix matches first: they are what the user is most likely typing.
            ->orderByRaw("CASE WHEN name_key LIKE ? ESCAPE '!' THEN 0 ELSE 1 END", [$this->escapeLike($term) . '%'])
            ->orderByDesc('purchases_count')
            ->orderBy('name')
            ->limit(6)
            ->get(['id', 'name', 'aisle', 'brand', 'unit', 'default_quantity', 'nutri_score', 'image_url', 'image_path']);

        return response()->json($products->map(fn(Product $p) => [
            'id' => $p->id,
            'name' => $names->get($p->id)?->name ?? $p->name,
            'full_name' => $p->name,
            'brand' => $p->brand,
            'unit' => $p->unit,
            'default_quantity' => $p->default_quantity,
            'nutri_score' => $p->nutri_score,
            'image' => $p->imageUrl(),
            'emoji' => Aisles::describe($p->name, $p->aisle)['emoji'],
            'purchases_count' => $p->purchases_count,
        ]));
    }

    private function escapeLike(string $term): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Product::nameKey($term));
    }

    public function categories(Request $request): JsonResponse
    {
        $categories = Product::forUser($request->user())
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values();
        return response()->json($categories);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'brand' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:50|unique:products,barcode',
            'category' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:50',
            'default_quantity' => 'nullable|numeric|min:0.01',
            'image_url' => 'nullable|url:http,https|max:500',
            'nutrition' => 'nullable|array|max:20',
            'nutrition.*' => 'nullable|numeric|min:0|max:99999',
        ]);
        $validated['user_id'] = $request->user()->id;
        $validated['unit'] ??= 'piece';
        $validated['default_quantity'] ??= 1;
        return response()->json(Product::create($validated), 201);
    }

    public function show(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->user_id === $request->user()->id, 403);
        return response()->json($product);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->user_id === $request->user()->id, 403);
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:5000',
            'brand' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:50|unique:products,barcode,' . $product->id,
            'category' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:50',
            'default_quantity' => 'nullable|numeric|min:0.01',
            'image_url' => 'nullable|url:http,https|max:500',
            'nutrition' => 'nullable|array|max:20',
            'nutrition.*' => 'nullable|numeric|min:0|max:99999',
        ]);
        $product->update($validated);
        return response()->json($product);
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->user_id === $request->user()->id, 403);
        // Deleting it would erase what was bought; the web page refuses too.
        abort_if($product->purchases()->exists(), 409, __('messages.product_has_purchases'));
        $product->delete();
        return response()->json(null, 204);
    }
}
