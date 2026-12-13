<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PayoutMethod;
use App\Enums\PayoutStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Money sent to a linguist (outside the app) for completed assignments. Changed only by LinguistPayoutService. */
class LinguistPayout extends Model
{
    /** @var list<string> */
    protected $fillable = ['note'];

    protected function casts(): array
    {
        return [
            'status' => PayoutStatus::class,
            'method' => PayoutMethod::class,
            'amount_cents' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** @return BelongsTo<Linguist, $this> */
    public function linguist(): BelongsTo
    {
        return $this->belongsTo(Linguist::class);
    }

    /** @return HasMany<Assignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'payout_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    /** @return BelongsTo<Admin, $this> */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'paid_by');
    }
}
