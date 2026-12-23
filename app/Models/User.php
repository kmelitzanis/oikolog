<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUlids, Notifiable;

    protected $fillable = [
        'name', 'gender', 'email', 'password', 'avatar_url',
        'currency_code', 'default_account_id', 'timezone', 'notifications_enabled',
        'family_id', 'family_role', 'locale', 'is_admin',
        'two_factor_secret', 'two_factor_enabled',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected function casts(): array
    {
        return [
            'password'              => 'hashed',
            'notifications_enabled' => 'boolean',
            'is_admin' => 'boolean',
            'two_factor_enabled' => 'boolean',
            // Whoever reads the database must not be able to make codes.
            'two_factor_secret' => 'encrypted',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class, 'created_by');
    }

    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'paid_by');
    }

    /** The account the pay modal opens on unless the bill names its own. */
    public function defaultAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'default_account_id');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /**
     * The name as it should be read in a sentence. Greek puts a definite article
     * before a personal name and inflects it by gender, so "Κώστας" becomes
     * "Ο Κώστας" and "Μαρία" becomes "Η Μαρία"; an unset gender falls back to
     * the neutral "Ο/Η". Other locales just get the bare name.
     */
    public function subjectName(?string $locale = null): string
    {
        $locale ??= $this->locale ?: app()->getLocale();

        if ($locale !== 'el') {
            return $this->name;
        }

        $article = match ($this->gender) {
            'male'   => 'Ο',
            'female' => 'Η',
            default  => 'Ο/Η',
        };

        return $article . ' ' . $this->name;
    }

    /**
     * The ids of everyone whose activity this user may see: their family's
     * members, or just themself without a family.
     *
     * @return array<int, string>
     */
    public function householdIds(): array
    {
        if (! $this->family_id) {
            return [$this->getKey()];
        }

        return static::where('family_id', $this->family_id)->pluck('id')->all();
    }

    public function isAdmin(): bool
    {
        return (bool)$this->is_admin;
    }

    public function isFamilyOwner(): bool
    {
        return $this->family_role === 'owner';
    }

    public function isFamilyAdmin(): bool
    {
        return in_array($this->family_role, ['owner', 'admin']);
    }

    // Helper to get avatar url — prefer media library if available
    public function avatarUrl(): ?string
    {
        if (method_exists($this, 'hasMedia') && $this->hasMedia('avatars')) {
            if (method_exists($this, 'getFirstMediaUrl')) {
                // Try thumbnail first if available
                return $this->getFirstMediaUrl('avatars', 'thumb') ?: $this->getFirstMediaUrl('avatars') ?: $this->avatar_url;
            }
        }
        return $this->avatar_url;
    }

    // Provide a no-op conversion registrar if medialibrary is installed; guarded so no fatal when absent
    public function registerMediaConversions($media = null): void
    {
        if (!method_exists($this, 'addMediaConversion')) return;

        $this->addMediaConversion('thumb')
            ->fit('crop', 256, 256)
            ->performOnCollections('avatars');
    }
}
