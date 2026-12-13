<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ActivityCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Append-only audit record. Written only through ActivityLogService.
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'category',
        'event',
        'description',
        'causer_type',
        'causer_id',
        'subject_type',
        'subject_id',
        'properties',
        'ip_address',
        'user_agent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ActivityCategory::class,
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Activity logs cannot be changed.'));
        static::deleting(fn (): never => throw new LogicException('Activity logs cannot be deleted.'));
    }

    /** @return MorphTo<Model, $this> */
    public function causer(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** Who did it, for display: "Sadia Rahman (Admin)", "Guest", ... */
    public function causerName(): string
    {
        return match (true) {
            $this->causer instanceof Admin => $this->causer->name,
            $this->causer instanceof Linguist => $this->causer->fullName(),
            $this->causer instanceof User => $this->causer->name,
            $this->causer_id !== null => __('Deleted account #:id', ['id' => $this->causer_id]),
            default => __('Guest'),
        };
    }

    public function causerKind(): string
    {
        return match ($this->causer_type) {
            (new Admin())->getMorphClass() => __('Admin'),
            (new Linguist())->getMorphClass() => __('Linguist'),
            (new User())->getMorphClass() => __('Customer'),
            default => __('Not signed in'),
        };
    }

    /** @param Builder<ActivityLog> $query */
    public function scopeCategory(Builder $query, ActivityCategory $category): void
    {
        $query->where('category', $category->value);
    }
}
