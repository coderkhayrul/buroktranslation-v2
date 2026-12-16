<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    protected $fillable = [
        'faq_category_id',
        'question',
        'answer',
        'is_published',
        'show_on_homepage',
        'sort_order',
    ];

    protected $attributes = [
        'is_published' => true,
        'show_on_homepage' => false,
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'show_on_homepage' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<FaqCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(FaqCategory::class, 'faq_category_id');
    }

    /** @param Builder<Faq> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** @param Builder<Faq> $query */
    public function scopeHomepage(Builder $query): void
    {
        $query->where('is_published', true)->where('show_on_homepage', true);
    }

    /** @param Builder<Faq> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}
