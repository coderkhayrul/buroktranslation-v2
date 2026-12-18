<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Admin-edited content of one error page (401, 403, 404, 500 or 503). */
class ErrorPage extends Model
{
    protected $fillable = [
        'code',
        'badge',
        'title',
        'message',
        'primary_label',
        'primary_url',
        'secondary_label',
        'secondary_url',
        'show_support',
        'icon',
        'is_enabled',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'code' => 'integer',
            'show_support' => 'boolean',
            'is_enabled' => 'boolean',
        ];
    }

    /** @return BelongsTo<Admin, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }
}
