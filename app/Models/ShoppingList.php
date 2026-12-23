<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShoppingList extends Model
{
    use HasUlids, HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'is_completed',
        'is_shared',
    ];

    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'is_shared' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Groceries are the household's business unless someone says otherwise.
        static::creating(function (self $list) {
            $list->is_shared ??= $list->user?->family_id !== null;
        });
    }

    /**
     * Lists a user can open: their own, and the shared ones of whoever is in
     * their family now. Going by the owner's present family means a list
     * follows its owner when they leave, with nothing to clean up.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where($this->qualifyColumn('user_id'), $user->getKey());

            if ($user->family_id) {
                $q->orWhere(fn (Builder $shared) => $shared
                    ->where($this->qualifyColumn('is_shared'), true)
                    ->whereIn($this->qualifyColumn('user_id'), User::where('family_id', $user->family_id)->select('id')));
            }
        });
    }

    /** The same rule as `visibleTo()`, for a list already in hand. */
    public function isVisibleTo(User $user): bool
    {
        return $this->isOwnedBy($user)
            || ($this->is_shared && $user->family_id !== null && $this->user?->family_id === $user->family_id);
    }

    public function isOwnedBy(User $user): bool
    {
        return (string) $this->user_id === (string) $user->getKey();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShoppingListItem::class);
    }
}
