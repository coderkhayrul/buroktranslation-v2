<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderFileKind;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A document stored privately for an order: what to translate, and what the linguist delivered. */
class OrderFile extends Model
{
    use HasUuids;

    /** Set only by OrderFileService. @var list<string> */
    protected $fillable = [];

    protected function casts(): array
    {
        return ['kind' => OrderFileKind::class, 'size' => 'integer'];
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Assignment, $this> */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function sizeLabel(): string
    {
        return $this->size >= 1048576 ? number_format($this->size / 1048576, 1).' MB' : max(1, (int) round($this->size / 1024)).' KB';
    }
}
