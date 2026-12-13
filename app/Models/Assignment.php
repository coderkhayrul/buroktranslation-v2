<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AssignmentStatus;
use App\Enums\OrderFileKind;
use App\Enums\PayoutStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One order (or one language of it) given to one linguist. Status changes only in AssignmentService. */
class Assignment extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'order_id',
        'linguist_id',
        'source_language_id',
        'target_language_id',
        'unit',
        'units',
        'rate_micros',
        'payout_cents',
        'due_at',
        'instructions',
    ];

    protected function casts(): array
    {
        return [
            'status' => AssignmentStatus::class,
            'units' => 'integer',
            'rate_micros' => 'integer',
            'payout_cents' => 'integer',
            'due_at' => 'datetime',
            'accepted_at' => 'datetime',
            'started_at' => 'datetime',
            'delivered_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Linguist, $this> */
    public function linguist(): BelongsTo
    {
        return $this->belongsTo(Linguist::class);
    }

    /** @return BelongsTo<Language, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'source_language_id');
    }

    /** @return BelongsTo<Language, $this> */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'target_language_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_by');
    }

    /** @return BelongsTo<LinguistPayout, $this> */
    public function payout(): BelongsTo
    {
        return $this->belongsTo(LinguistPayout::class, 'payout_id');
    }

    /** @return HasMany<AssignmentNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(AssignmentNote::class);
    }

    /** Files the linguist delivered for this assignment. @return HasMany<OrderFile, $this> */
    public function deliveredFiles(): HasMany
    {
        return $this->hasMany(OrderFile::class)->whereIn('kind', [OrderFileKind::Translation->value, OrderFileKind::Certificate->value]);
    }

    /** @param Builder<Assignment> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', AssignmentStatus::activeValues());
    }

    public function pairLabel(): string
    {
        return ($this->source?->name_en ?? '?').' → '.($this->target?->name_en ?? '?');
    }

    /** Pages of work, with word jobs converted at the configured words per page. */
    public function pageEquivalent(): int
    {
        return $this->unit === 'word'
            ? (int) ceil($this->units / max(1, (int) config('documents.words_per_page', 250)))
            : $this->units;
    }

    public function isOverdue(): bool
    {
        return $this->status->isActive() && $this->status !== AssignmentStatus::Delivered && $this->due_at->isPast();
    }

    /** "pending" until a paid payout covers it. */
    public function payoutState(): string
    {
        return $this->payout?->status === PayoutStatus::Paid ? 'paid' : 'pending';
    }
}
