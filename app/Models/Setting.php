<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One stored setting. Plain values live in `value` (JSON); credentials live
 * in `encrypted_value`, which the `encrypted` cast encrypts with APP_KEY.
 * Read settings through App\Services\Settings\SettingService, not this model.
 */
class Setting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'encrypted_value',
        'updated_by',
    ];

    protected $hidden = [
        'encrypted_value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
            'encrypted_value' => 'encrypted',
        ];
    }

    /** @return BelongsTo<Admin, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }
}
