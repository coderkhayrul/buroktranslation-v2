<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CmsPageType;
use App\Enums\ContentStatus;
use App\Models\Concerns\HasSeoMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A CMS page, use case or industry page. */
class CmsPage extends Model
{
    use HasSeoMeta;

    protected $fillable = [
        'type',
        'title',
        'slug',
        'category',
        'excerpt',
        'body',
        'featured_media_id',
        'status',
        'published_at',
        'sort_order',
        'meta_title',
        'meta_description',
        'canonical_url',
        'og_title',
        'og_description',
        'og_image_id',
        'noindex',
    ];

    protected $attributes = [
        'status' => 'draft',
        'noindex' => false,
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'type' => CmsPageType::class,
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'sort_order' => 'integer',
            'noindex' => 'boolean',
        ];
    }

    /** @return BelongsTo<Admin, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }

    /** @param Builder<CmsPage> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ContentStatus::Published->value)->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function isPublished(): bool
    {
        return $this->status === ContentStatus::Published && ($this->published_at === null || $this->published_at->isPast());
    }

    public function url(): string
    {
        return url($this->type->path($this->slug));
    }
}
