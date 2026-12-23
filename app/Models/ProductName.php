<?php

namespace App\Models;

use App\Models\Concerns\CapitalizesName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * What one person calls a product: they write "milk", they mean this carton.
 * Written when a barcode is scanned onto a list line, and known to the family.
 */
class ProductName extends Model
{
    use CapitalizesName;

    protected $fillable = ['user_id', 'product_id', 'name', 'name_key'];

    /**
     * The words a user knows, their own first: when the family has scanned
     * something under a name, that name works for everyone in it.
     */
    public static function knownTo(User $user): Collection
    {
        return static::whereIn('user_id', $user->householdIds())
            ->orderBy('updated_at')
            ->get()
            // Later entries win in keyBy(), so the user's own go last.
            ->sortBy(fn (self $n) => $n->user_id === $user->id ? 1 : 0)
            ->keyBy('name_key');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
