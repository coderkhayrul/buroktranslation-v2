<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\CustomerStatus;
use App\Enums\TeamRole;
use App\Notifications\Auth\QueuedVerifyEmail;
use App\Notifications\Auth\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A customer of the public website (guard: web).
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var list<string> */
    protected $fillable = [
        'first_name',
        'last_name',
        'name',
        'account_type',
        'company_name',
        'email',
        'phone',
        'ship_address_line',
        'ship_city',
        'ship_postal_code',
        'ship_country',
        'password',
        'newsletter_opt_in',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'account_type' => AccountType::class,
            'newsletter_opt_in' => 'boolean',
            'team_role' => TeamRole::class,
            'status' => CustomerStatus::class,
        ];
    }

    public function isBusiness(): bool
    {
        return $this->account_type === AccountType::Business;
    }

    public function isSuspended(): bool
    {
        return $this->status === CustomerStatus::Suspended;
    }

    /** @return BelongsTo<BusinessAccount, $this> */
    public function businessAccount(): BelongsTo
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Owner or admin of a business account: sees every team order and invoice, manages the team. */
    public function managesTeam(): bool
    {
        return BusinessAccount::enabled() && $this->business_account_id !== null && $this->team_role?->managesTeam() === true;
    }

    /** The full name, or the email when no name was given. */
    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name) ?: (string) $this->email;
    }

    /** "Sofia R.": how a review is signed. */
    public function shortName(): string
    {
        $last = mb_substr(trim((string) $this->last_name), 0, 1);

        return trim($this->first_name.($last !== '' ? ' '.mb_strtoupper($last).'.' : '')) ?: 'Customer';
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token, 'password.reset'));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedVerifyEmail());
    }
}
