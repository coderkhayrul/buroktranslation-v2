<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LinguistStatus;
use App\Enums\PayoutMethod;
use App\Notifications\Auth\ResetPasswordNotification;
use Database\Factories\LinguistFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A translator working through the linguist portal (guard: linguist).
 */
class Linguist extends Authenticatable
{
    /** @use HasFactory<LinguistFactory> */
    use HasFactory, Notifiable;

    /** @var list<string> */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'password',
        'country',
        'specializations',
        'weekly_capacity_pages',
        'is_available',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
        'payout_details',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => LinguistStatus::class,
            'approved_at' => 'datetime',
            'suspended_at' => 'datetime',
            'last_login_at' => 'datetime',
            'specializations' => 'array',
            'weekly_capacity_pages' => 'integer',
            'page_rate_micros' => 'integer',
            'word_rate_micros' => 'integer',
            'nda_signed_at' => 'datetime',
            'is_available' => 'boolean',
            'payout_method' => PayoutMethod::class,
            'payout_details' => 'encrypted:array',
        ];
    }

    /** @return BelongsTo<Admin, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    /** @return HasMany<LinguistLanguagePair, $this> */
    public function languagePairs(): HasMany
    {
        return $this->hasMany(LinguistLanguagePair::class);
    }

    /** @return HasMany<Assignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /** @return HasMany<LinguistPayout, $this> */
    public function payouts(): HasMany
    {
        return $this->hasMany(LinguistPayout::class);
    }

    /** @param Builder<Linguist> $query */
    public function scopeStatus(Builder $query, LinguistStatus $status): void
    {
        $query->where('status', $status->value);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function hasSignedNda(): bool
    {
        return $this->nda_signed_at !== null;
    }

    /** Pay per unit ("page" or "word") in micro-dollars, or null when not set. */
    public function rateMicros(string $unit): ?int
    {
        return $unit === 'word' ? $this->word_rate_micros : $this->page_rate_micros;
    }

    public function isApproved(): bool
    {
        return $this->status === LinguistStatus::Approved;
    }

    public function isSuspended(): bool
    {
        return $this->status === LinguistStatus::Suspended;
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token, 'linguist.password.reset'));
    }
}
