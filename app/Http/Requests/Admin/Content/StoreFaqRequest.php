<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Models\Faq;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', Faq::class);
    }

    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:10000'],
            'faq_category_id' => ['nullable', 'integer', Rule::exists('faq_categories', 'id')],
            'is_published' => ['nullable', 'boolean'],
            'show_on_homepage' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function attributes(): array
    {
        return ['faq_category_id' => 'category'];
    }

    /** @return array<string, mixed> */
    public function faqData(): array
    {
        return [
            'question' => trim((string) $this->validated('question')),
            'answer' => (string) $this->validated('answer'),
            'faq_category_id' => filled($this->validated('faq_category_id')) ? (int) $this->validated('faq_category_id') : null,
            'is_published' => $this->boolean('is_published'),
            'show_on_homepage' => $this->boolean('show_on_homepage'),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
        ];
    }
}
