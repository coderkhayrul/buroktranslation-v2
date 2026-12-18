<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

use App\Models\ErrorPage;
use App\Services\Content\ErrorPageService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Settings -> Error pages: one page's texts, buttons, icon and switches. */
class UpdateErrorPageRequest extends FormRequest
{
    private ?ErrorPage $page = null;

    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('update', $this->errorPage());
    }

    /** The page named in the URL; a new record when it was never saved. */
    public function errorPage(): ErrorPage
    {
        return $this->page ??= app(ErrorPageService::class)->find((int) $this->route('code'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $link = 'regex:'.ErrorPageService::LINK_PATTERN;

        return [
            'badge' => ['required', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:500'],
            'primary_label' => ['required', 'string', 'max:40'],
            'primary_url' => ['required', 'string', 'max:255', $link],
            'secondary_label' => ['nullable', 'string', 'max:40'],
            'secondary_url' => ['nullable', 'string', 'max:255', $link],
            'icon' => ['nullable', 'string', Rule::in(array_keys(config('error_pages.icons')))],
            'show_support' => ['nullable', 'boolean'],
            'is_enabled' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (filled($this->input('secondary_label')) !== filled($this->input('secondary_url'))) {
                $validator->errors()->add('secondary_url', 'Enter both a label and a link for the second button, or leave both empty.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'primary_url.regex' => 'Use a site path like /order or a full https:// link.',
            'secondary_url.regex' => 'Use a site path like /order or a full https:// link.',
            'icon.in' => 'Choose an icon from the list.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'primary_label' => 'main button label',
            'primary_url' => 'main button link',
            'secondary_label' => 'second button label',
            'secondary_url' => 'second button link',
        ];
    }

    /** @return array<string, mixed> */
    public function pageData(): array
    {
        return [
            ...$this->safe()->except(['show_support', 'is_enabled']),
            'show_support' => $this->boolean('show_support'),
            'is_enabled' => $this->boolean('is_enabled'),
        ];
    }
}
