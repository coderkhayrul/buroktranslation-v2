<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExperienceLevel;
use App\Enums\LinguistApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/** An application sent from the "Become a translator" page. Status changes only in LinguistApplicationService. */
class LinguistApplication extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'country',
        'language_pairs',
        'experience',
        'weekly_hours',
        'specializations',
        'certifications',
        'portfolio_url',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'language_pairs' => 'array',
            'specializations' => 'array',
            'experience' => ExperienceLevel::class,
            'status' => LinguistApplicationStatus::class,
            'weekly_hours' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** @return BelongsTo<Admin, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    /** @return BelongsTo<Linguist, $this> */
    public function linguist(): BelongsTo
    {
        return $this->belongsTo(Linguist::class);
    }

    /** "Spanish → English" labels for the stored pairs. @return Collection<int, string> */
    public function pairLabels(): Collection
    {
        $pairs = collect($this->language_pairs ?? []);
        $names = Language::query()->whereKey($pairs->flatMap(fn (array $p): array => [$p['source_language_id'], $p['target_language_id']])->unique())->pluck('name_en', 'id');

        return $pairs->map(fn (array $p): string => ($names[$p['source_language_id']] ?? '?').' → '.($names[$p['target_language_id']] ?? '?'));
    }

    /** First and last name for the linguist account. @return array{0: string, 1: string} */
    public function splitName(): array
    {
        $parts = preg_split('/\s+/', trim($this->full_name), 2) ?: [''];

        return [$parts[0], $parts[1] ?? ''];
    }
}
