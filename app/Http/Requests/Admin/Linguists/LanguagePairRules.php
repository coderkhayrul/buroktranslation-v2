<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Linguists;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Shared rules for a list of language pairs (admin profile edit and the linguist's own profile). */
trait LanguagePairRules
{
    /** @return array<string, mixed> */
    protected function pairRules(): array
    {
        return [
            'pairs' => ['required', 'array', 'min:1', 'max:20'],
            'pairs.*.source_language_id' => ['required', 'integer', Rule::exists('languages', 'id')],
            'pairs.*.target_language_id' => ['required', 'integer', 'different:pairs.*.source_language_id', Rule::exists('languages', 'id')],
        ];
    }

    /** @return array<string, string> */
    protected function pairMessages(): array
    {
        return [
            'pairs.required' => 'Add at least one language pair.',
            'pairs.*.*.required' => 'Choose both languages for each pair.',
            'pairs.*.target_language_id.different' => 'A pair needs two different languages.',
        ];
    }

    protected function prepareLanguagePairs(): void
    {
        // Rows left completely empty are ignored.
        $this->merge(['pairs' => array_values(array_filter((array) $this->input('pairs', []), fn ($p): bool => is_array($p) && (filled($p['source_language_id'] ?? null) || filled($p['target_language_id'] ?? null))))]);
    }

    /** @return list<array{source_language_id: int, target_language_id: int}> */
    protected function validatedPairs(): array
    {
        return array_map(fn (array $p): array => ['source_language_id' => (int) $p['source_language_id'], 'target_language_id' => (int) $p['target_language_id']], $this->validated('pairs'));
    }
}
