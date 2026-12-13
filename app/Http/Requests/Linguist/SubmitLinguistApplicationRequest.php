<?php

declare(strict_types=1);

namespace App\Http\Requests\Linguist;

use App\Enums\ExperienceLevel;
use App\Enums\Specialization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** The "Become a translator" application (public, AJAX). */
class SubmitLinguistApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'full_name' => trim((string) $this->input('full_name')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'pairs' => array_values(array_filter((array) $this->input('pairs', []), 'is_array')),
        ]);
    }

    public function rules(): array
    {
        $cvTypes = ['pdf' => ['application/pdf'], ...array_intersect_key((array) config('linguists.delivery_types'), array_flip(['doc', 'docx']))];

        return [
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-.\s]+$/'],
            'country' => ['required', 'string', Rule::in(config('linguists.countries'))],
            'pairs' => ['required', 'array', 'min:1', 'max:'.config('linguists.max_pairs')],
            'pairs.*.source_language_id' => ['required', 'integer', Rule::exists('languages', 'id')->where('is_active', true)],
            'pairs.*.target_language_id' => ['required', 'integer', 'different:pairs.*.source_language_id', Rule::exists('languages', 'id')->where('is_active', true)],
            'experience' => ['required', Rule::enum(ExperienceLevel::class)],
            'weekly_hours' => ['required', 'integer', 'between:5,40'],
            'specializations' => ['nullable', 'array'],
            'specializations.*' => [Rule::enum(Specialization::class)],
            'certifications' => ['nullable', 'string', 'max:255'],
            'cv' => ['required', 'file', 'max:'.config('linguists.cv_max_kb'), 'extensions:pdf,doc,docx', 'mimetypes:'.implode(',', array_merge(...array_values($cvTypes)))],
            'portfolio_url' => ['nullable', 'string', 'max:255', 'url:https,http'],
            'note' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.required' => 'Enter your full name.',
            'country.*' => 'Choose your country.',
            'pairs.*' => 'Add at least one complete language pair with two different languages.',
            'pairs.*.*' => 'Add at least one complete language pair with two different languages.',
            'experience.*' => 'Choose your experience.',
            'cv.required' => 'Upload your CV as a PDF or Word file.',
            'cv.max' => 'Your CV is larger than 10 MB.',
            'cv.extensions' => 'Upload your CV as a PDF or Word file.',
            'cv.mimetypes' => 'Upload your CV as a PDF or Word file.',
            'portfolio_url.url' => 'Enter a full link starting with https://',
            'consent.accepted' => 'Please agree so we can review your application.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $keys = collect($this->input('pairs', []))->map(fn (array $p): string => ($p['source_language_id'] ?? '').'-'.($p['target_language_id'] ?? ''));

                if ($keys->duplicates()->isNotEmpty()) {
                    $validator->errors()->add('pairs', 'Each language pair only needs to be added once.');
                }
            },
        ];
    }

    /** @return array<string, mixed> */
    public function applicationData(): array
    {
        $data = $this->safe()->except(['cv', 'consent', 'pairs']);
        $data['language_pairs'] = array_map(fn (array $p): array => [
            'source_language_id' => (int) $p['source_language_id'],
            'target_language_id' => (int) $p['target_language_id'],
        ], $this->validated('pairs'));
        $data['specializations'] = array_values(array_unique($data['specializations'] ?? []));

        return $data;
    }
}
