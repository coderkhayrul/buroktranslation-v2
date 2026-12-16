<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AssignmentStatus;
use App\Enums\OrderFileKind;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderPurpose;
use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A customer order: what to translate, the price (integer cents) and the workflow status.
 * paid_cents / refunded_cents are kept by PaymentService only; status and its timestamps by OrderWorkflowService.
 */
class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'service_type',
        'quantity',
        'source_language_id',
        'target_language_id',
        'purpose',
        'rush',
        'notarization',
        'apostille',
        'printed_copy',
        'name_spelling',
        'customer_notes',
        'notify_email',
        'notify_sms',
        'details',
        'promo_code_id',
        'promo_code',
        'subtotal_cents',
        'discount_cents',
        'total_cents',
        'currency',
    ];

    protected $attributes = [
        'currency' => 'USD',
        'payment_status' => 'unpaid',
        'status' => 'pending_payment',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->number ??= static::newNumber();
        });
    }

    /** "BT-" and 6 digits, like the design (BT-480211). */
    public static function newNumber(): string
    {
        do {
            $number = 'BT-'.random_int(100000, 999999);
        } while (static::query()->where('number', $number)->exists());

        return $number;
    }

    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'quantity' => 'integer',
            'details' => 'array',
            'subtotal_cents' => 'integer',
            'discount_cents' => 'integer',
            'total_cents' => 'integer',
            'payment_status' => OrderPaymentStatus::class,
            'paid_cents' => 'integer',
            'refunded_cents' => 'integer',
            'paid_at' => 'datetime',
            'status' => OrderStatus::class,
            'purpose' => OrderPurpose::class,
            'rush' => 'boolean',
            'notarization' => 'boolean',
            'apostille' => 'boolean',
            'printed_copy' => 'boolean',
            'notify_email' => 'boolean',
            'notify_sms' => 'boolean',
            'payment_gateway' => PaymentGateway::class,
            'placed_at' => 'datetime',
            'due_at' => 'datetime',
            'files_checked_at' => 'datetime',
            'translating_at' => 'datetime',
            'review_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'revision_requested_at' => 'datetime',
            'files_deleted_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<PromoCode, $this> */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** @return BelongsTo<BusinessAccount, $this> */
    public function businessAccount(): BelongsTo
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    /** @return HasOne<Review, $this> */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * Orders a signed-in customer may open: their own, and every order of their company
     * when they are its owner or an admin.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(function (Builder $q) use ($user): void {
            $q->where('user_id', $user->id);

            if ($user->managesTeam()) {
                $q->orWhere('business_account_id', $user->business_account_id);
            }
        });
    }

    public function isVisibleTo(User $user): bool
    {
        return $this->user_id === $user->id
            || ($user->managesTeam() && $this->business_account_id !== null && $this->business_account_id === $user->business_account_id);
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function isPaid(): bool
    {
        return in_array($this->payment_status, [OrderPaymentStatus::Paid, OrderPaymentStatus::PartiallyRefunded, OrderPaymentStatus::Refunded], true);
    }

    /** @return HasMany<Assignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /** @return HasMany<OrderFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(OrderFile::class);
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

    /** @return BelongsTo<Quote, $this> */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    /** @return HasMany<OrderNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class);
    }

    /** @return HasOne<Shipment, $this> */
    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    /** @return HasMany<OrderFile, $this> */
    public function sourceFiles(): HasMany
    {
        return $this->files()->where('kind', OrderFileKind::Source->value);
    }

    /** Translations and certificates released to the customer. @return HasMany<OrderFile, $this> */
    public function releasedFiles(): HasMany
    {
        return $this->files()->whereNotNull('released_at')->where('kind', '!=', OrderFileKind::Source->value);
    }

    /** Paid, open and no linguist working on it (no offered or active assignment). */
    public function scopeUnassigned(Builder $query): void
    {
        $query->whereIn('status', OrderStatus::openValues())
            ->whereDoesntHave('assignments', fn (Builder $a) => $a->whereIn('status', AssignmentStatus::activeValues()));
    }

    public function pairLabel(): string
    {
        return ($this->source?->name_en ?? '?').' → '.($this->target?->name_en ?? '?');
    }

    public function isOverdue(): bool
    {
        return $this->status->isOpen() && $this->due_at !== null && $this->due_at->isPast();
    }

    /** "1 page" / "1,200 words". */
    public function quantityLabel(): string
    {
        $unit = $this->service_type->unit();

        return number_format($this->quantity).' '.($this->quantity === 1 ? $unit : $unit.'s');
    }
}
