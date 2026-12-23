<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A name its household said needs no barcode, so the list stops asking.
 * Kept by name rather than by line: the same word next week is not asked again.
 */
class BarcodeSkip extends Model
{
    protected $fillable = ['user_id', 'name_key'];

    /** @return list<string> the names (as Product::nameKey) left alone */
    public static function keysFor(User $user): array
    {
        return static::whereIn('user_id', $user->householdIds())->distinct()->pluck('name_key')->all();
    }
}
