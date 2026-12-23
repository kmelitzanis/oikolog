<?php

namespace App\Models;

use App\Models\Concerns\CapitalizesName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One entry in the shared product catalogue.
 *
 * The catalogue is common to everyone and builds itself: scanning a barcode on
 * a shopping list creates the product, and from then on every list that item
 * appears on points at the same record. `user_id` records who first added it,
 * nothing more — it does not limit who can see it.
 */
class Product extends Model
{
    use CapitalizesName, HasFactory;

    public const SOURCE_API = 'open_food_facts';
    public const SOURCE_MANUAL = 'manual';

    /** Nutri-Score grades, best first. */
    public const GRADES = ['a', 'b', 'c', 'd', 'e'];

    protected $fillable = [
        'name', 'description', 'ingredients_text', 'allergens', 'brand', 'barcode',
        'category', 'aisle', 'unit', 'default_quantity', 'net_quantity', 'serving_size',
        'image_path', 'image_url', 'nutrition', 'nutri_score', 'eco_score',
        'nova_group', 'source', 'last_synced_at', 'is_edited', 'user_id',
    ];

    protected $casts = [
        'nutrition' => 'array',
        'allergens' => 'array',
        'default_quantity' => 'float',
        'nova_group' => 'integer',
        'is_edited' => 'boolean',
        'last_synced_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $product) {
            if ($product->isDirty('name') || $product->name_key === null) {
                $product->name_key = self::nameKey((string) $product->name);
            }
        });
    }

    /**
     * The form of a name that matching compares: trimmed, single-spaced,
     * lowercased and without accents, so "Φακές", "ΦΑΚΕΣ" and "φακες" are
     * one product. Worked out here rather than in SQL because SQLite's
     * LOWER() leaves Greek untouched.
     */
    public static function nameKey(string $name): string
    {
        $key = mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)));

        if (class_exists(\Normalizer::class)) {
            $key = preg_replace('/\p{Mn}+/u', '', \Normalizer::normalize($key, \Normalizer::FORM_D));
        }

        return $key;
    }

    /** The product whose name matches, as nameKey() compares them. */
    public function scopeNamed($query, string $name)
    {
        return $query->where('name_key', self::nameKey($name));
    }

    // ── Relations ──────────────────────────────────────────────────────────────
    public function purchases(): HasMany
    {
        return $this->hasMany(ProductPurchase::class);
    }

    public function listItems(): HasMany
    {
        return $this->hasMany(ShoppingListItem::class);
    }

    /** What people call this product on their lists. */
    public function names(): HasMany
    {
        return $this->hasMany(ProductName::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ── Scopes ─────────────────────────────────────────────────────────────────

    /**
     * Kept for callers that still scope by user. The catalogue is shared, so
     * this deliberately filters nothing.
     */
    public function scopeForUser($query, $user)
    {
        return $query;
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('brand', 'like', "%{$term}%")
                ->orWhere('barcode', 'like', "%{$term}%");
        });
    }

    public function scopeGrade($query, string $grade)
    {
        return $query->where('nutri_score', strtolower($grade));
    }

    // ── Presentation ───────────────────────────────────────────────────────────

    /** A locally stored image wins over the remote one — it outlives the source. */
    public function imageUrl(): ?string
    {
        if ($this->image_path) {
            return asset('storage/' . ltrim($this->image_path, '/'));
        }

        return $this->image_url ?: null;
    }

    public function grade(): ?string
    {
        $grade = strtolower((string) $this->nutri_score);

        return in_array($grade, self::GRADES, true) ? $grade : null;
    }

    /** Whether a refresh from the barcode API is possible at all. */
    public function isRefreshable(): bool
    {
        return (bool) $this->barcode;
    }

    /** The nutrition values that are actually filled in, in display order. */
    public function nutritionFacts(): array
    {
        $order = ['calories', 'protein', 'carbs', 'sugar', 'fat', 'saturated_fat', 'fiber', 'salt', 'sodium'];
        $values = $this->nutrition ?? [];
        $facts = [];

        foreach ($order as $key) {
            $value = $values[$key] ?? null;
            if ($value === null || $value === '') continue;
            $facts[$key] = (float) $value;
        }

        return $facts;
    }

    public function hasNutrition(): bool
    {
        return $this->nutritionFacts() !== [];
    }

    // ── Buying rhythm ──────────────────────────────────────────────────────────

    /**
     * Purchases, narrowed to the given buyers when any are named. The
     * catalogue is shared between households; their shopping is not.
     */
    public function purchasesBy(?array $buyerIds = null): HasMany
    {
        return $buyerIds === null
            ? $this->purchases()
            : $this->purchases()->whereIn('purchased_by', $buyerIds);
    }

    /**
     * The average number of days between purchases, or null when there is not
     * enough history to say anything honest (fewer than three buys).
     *
     * Two purchases can be a coincidence; three start to be a habit, and this
     * figure is only worth showing once it is one.
     */
    public function averageDaysBetweenPurchases(?array $buyerIds = null): ?int
    {
        $dates = $this->purchasesBy($buyerIds)->orderBy('purchased_at')->pluck('purchased_at');

        if ($dates->count() < 3) {
            return null;
        }

        $first = $dates->first();
        $last = $dates->last();
        $span = $first->diffInDays($last);

        return $span > 0 ? max(1, (int) round($span / ($dates->count() - 1))) : null;
    }

    /** When the rhythm suggests it will run out again. */
    public function expectedNextPurchase(?array $buyerIds = null): ?\Carbon\Carbon
    {
        $every = $this->averageDaysBetweenPurchases($buyerIds);
        $last = $this->purchasesBy($buyerIds)->max('purchased_at');

        return $every && $last ? \Carbon\Carbon::parse($last)->addDays($every) : null;
    }
}
