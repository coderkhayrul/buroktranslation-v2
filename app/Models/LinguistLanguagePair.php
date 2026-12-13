<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LinguistLanguagePair extends Model
{
    /** @var list<string> */
    protected $fillable = ['source_language_id', 'target_language_id'];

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

    public function label(): string
    {
        return ($this->source?->name_en ?? '?').' → '.($this->target?->name_en ?? '?');
    }
}
