<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A customer's review of a delivered order. Shown on the website once approved. */
class Review extends Model
{
    protected $fillable = [
        'rating',
        'title',
        'body',
        'author_location',
    ];

    protected $attributes = [
        'status' => 'pending',
        'is_featured' => false,
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'status' => ReviewStatus::class,
            'is_featured' => 'boolean',
            'replied_at' => 'datetime',
            'moderated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Admin, $this> */
    public function repliedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'replied_by_admin_id');
    }

    /** Published reviews; featured ones are picked for the homepage. */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ReviewStatus::Approved->value);
    }

    public function scopeFeatured(Builder $query): void
    {
        $query->published()->where('is_featured', true);
    }
}
