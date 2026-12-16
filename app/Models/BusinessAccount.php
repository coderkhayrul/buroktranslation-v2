<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BusinessAccountStatus;
use App\Enums\TeamRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A company: its team (users), custom rates and Net-30 billing. */
class BusinessAccount extends Model
{
    protected $fillable = [
        'name',
        'billing_email',
        'phone',
        'tax_id',
        'address_line',
        'city',
        'postal_code',
        'country',
    ];

    protected $attributes = [
        'status' => 'active',
        'net_terms' => false,
        'net_terms_days' => 30,
        'seat_limit' => 5,
    ];

    protected function casts(): array
    {
        return [
            'page_rate_cents' => 'integer',
            'word_rate_micros' => 'integer',
            'net_terms' => 'boolean',
            'net_terms_days' => 'integer',
            'seat_limit' => 'integer',
            'status' => BusinessAccountStatus::class,
        ];
    }

    /** @return HasMany<User, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasOne<User, $this> */
    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('team_role', TeamRole::Owner->value);
    }

    /** @return HasMany<BusinessInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(BusinessInvitation::class);
    }

    /** @return HasMany<BusinessInvitation, $this> */
    public function pendingInvitations(): HasMany
    {
        return $this->invitations()->whereNull('accepted_at')->where('expires_at', '>', now());
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Business accounts can be switched off as a whole (config/features.php). */
    public static function enabled(): bool
    {
        return (bool) config('features.business_accounts');
    }

    /** Active, and the feature is switched on: business rates, Net-30 ordering and invitations depend on this. */
    public function isActive(): bool
    {
        return self::enabled() && $this->status === BusinessAccountStatus::Active;
    }

    /** May order now and pay on the monthly invoice. */
    public function canOrderOnAccount(): bool
    {
        return $this->isActive() && $this->net_terms;
    }

    public function hasCustomRates(): bool
    {
        return $this->page_rate_cents !== null || $this->word_rate_micros !== null;
    }

    /** Members plus invitations still open. */
    public function seatsUsed(): int
    {
        return $this->members()->count() + $this->pendingInvitations()->count();
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $query->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('billing_email', 'like', $like));
        }
    }
}
