<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductName;
use App\Models\ProductPurchase;
use App\Models\ShoppingListItem;
use App\Models\User;
use App\Support\Aisles;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * What a household usually buys, for putting it on a list with one tap:
 * what it buys most, what it bought last, and what is probably running out.
 */
class ShoppingMemory
{
    private const LIMIT = 40;

    /** Offered until there is enough history to say something better. */
    private const STARTERS = [
        'milk', 'bread', 'eggs', 'tomatoes', 'potatoes', 'cheese', 'yogurt', 'chicken', 'bananas', 'pasta',
        'rice', 'olive_oil', 'coffee', 'water', 'toilet_paper', 'toothpaste', 'dish_soap', 'onions', 'lemons', 'apples',
    ];

    /** @return array{popular: array, recent: array, due: array} */
    public function for(User $user): array
    {
        $entries = $this->entries($user);

        $popular = $entries->sortByDesc(fn ($e) => [$e['count'], $e['last']])->take(self::LIMIT)->values();
        $known = $entries->pluck('key')->flip();
        foreach (self::STARTERS as $starter) {
            if ($popular->count() >= count(self::STARTERS)) {
                break;
            }
            $name = __('messages.starter_' . $starter);
            if (! $known->has(Product::nameKey($name))) {
                $popular->push($this->entry($name));
            }
        }

        return [
            'popular' => $popular->all(),
            'recent' => $entries->sortByDesc('last')->take(self::LIMIT)->values()->all(),
            'due' => $entries->filter(fn ($e) => $e['due'])->sortByDesc('count')->take(12)->values()->all(),
        ];
    }

    /** The unit price this household last paid, by product. */
    public function lastPrices(User $user, array $productIds): Collection
    {
        return ProductPurchase::whereIn('purchased_by', $user->householdIds())
            ->whereIn('product_id', array_filter($productIds))
            ->whereNotNull('price')
            ->orderBy('purchased_at')
            ->get(['product_id', 'price', 'unit'])
            ->keyBy('product_id'); // the latest one wins
    }

    private function entries(User $user): Collection
    {
        $bought = ProductPurchase::whereIn('purchased_by', $user->householdIds())
            ->groupBy('product_id')
            ->selectRaw('product_id, COUNT(*) AS times, MIN(purchased_at) AS first_at, MAX(purchased_at) AS last_at')
            ->toBase()->get()->keyBy('product_id');

        // Things written but never ticked still count as something you buy.
        $listed = ShoppingListItem::whereNotNull('product_id')
            ->whereHas('shoppingList', fn ($q) => $q->visibleTo($user))
            ->groupBy('product_id')
            ->selectRaw('product_id, MAX(created_at) AS last_at')
            ->toBase()->get()->keyBy('product_id');

        $names = $byKey = ProductName::knownTo($user);
        $byProduct = $names->keyBy('product_id');

        $products = Product::whereIn('id', $bought->keys()->merge($listed->keys())->merge($names->pluck('product_id'))->unique())
            ->get()->keyBy('id');
        $prices = $this->lastPrices($user, $products->keys()->all());

        // A name that was given a barcode since: its earlier purchases belong
        // to the product it turned out to be.
        $target = fn (Product $p) => ! $p->barcode && ($name = $byKey->get($p->name_key))
            ? $products->get($name->product_id, $p)
            : $p;

        return $products->groupBy(fn (Product $p) => $target($p)->id)
            ->map(function (Collection $group, $id) use ($products, $bought, $listed, $byProduct, $prices) {
                $ids = $group->pluck('id');
                $buys = $bought->only($ids->all());
                $times = (int) $buys->sum('times');
                $lastBuy = $buys->max('last_at');

                return $this->entry($byProduct->get($id)?->name ?? $products[$id]->name, $products[$id], [
                    'count' => $times,
                    'last' => (string) max($lastBuy, $listed->only($ids->all())->max('last_at')),
                    'due' => $this->isDue($times, $buys->min('first_at'), $lastBuy),
                    'price' => $ids->push($id)->map(fn ($i) => $prices->get($i)?->price)->filter()->last(),
                ]);
            })->values();
    }

    private function entry(string $name, ?Product $product = null, array $extra = []): array
    {
        return [
            'product_id' => $product?->id,
            'name' => $name,
            'key' => Product::nameKey($name),
            'brand' => $product?->brand,
            'image' => $product?->imageUrl(),
            'has_barcode' => (bool) $product?->barcode,
            ...Aisles::describe($name, $product?->aisle, $product?->name),
            'count' => 0, 'last' => '', 'due' => false, 'price' => null,
            ...$extra,
        ];
    }

    /**
     * Has the usual gap between purchases passed? Needs three of them, and
     * gives up on what was dropped long ago.
     */
    private function isDue(int $times, ?string $first, ?string $last): bool
    {
        if ($times < 3) {
            return false;
        }

        $gap = Carbon::parse($first)->diffInDays(Carbon::parse($last)) / ($times - 1);
        $since = Carbon::parse($last)->diffInDays(now());

        return $gap >= 1 && $since >= $gap - 1 && $since <= $gap * 4;
    }
}
