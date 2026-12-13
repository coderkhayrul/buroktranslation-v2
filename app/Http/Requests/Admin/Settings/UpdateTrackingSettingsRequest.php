<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

use App\Services\Settings\SettingService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/** Tracking and global SEO share one page; they are saved as two groups. */
class UpdateTrackingSettingsRequest extends SettingsRequest
{
    public const ROBOTS = ['index, follow', 'index, nofollow', 'noindex, follow', 'noindex, nofollow'];

    public function group(): string
    {
        return 'tracking';
    }

    public function rules(): array
    {
        $id = fn (string $toggle, string $pattern): array => [Rule::requiredIf($this->boolean($toggle)), 'nullable', 'string', 'max:40', "regex:$pattern"];

        return [
            ...$this->booleanRules(),
            'meta_pixel_id' => $id('meta_pixel_enabled', '/^\d{6,20}$/'),
            'ga4_id' => $id('ga4_enabled', '/^G-[A-Z0-9]{4,15}$/'),
            'gtm_id' => $id('gtm_enabled', '/^GTM-[A-Z0-9]{4,12}$/'),
            'clarity_id' => $id('clarity_enabled', '/^[a-z0-9]{6,20}$/'),
            'meta_title' => ['required', 'string', 'max:120'],
            'meta_description' => ['required', 'string', 'max:320'],
            'og_image' => ['nullable', File::types(['png', 'jpg', 'jpeg', 'webp'])->max(2048)],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['string'],
            'robots' => ['required', Rule::in(self::ROBOTS)],
        ];
    }

    public function messages(): array
    {
        return [
            'meta_pixel_id.regex' => 'The Pixel ID is the number in Events Manager, like 123456789012345.',
            'ga4_id.regex' => 'Use the Measurement ID, like G-ABC123XYZ.',
            'gtm_id.regex' => 'Use the container ID, like GTM-ABC1234.',
            'clarity_id.regex' => 'Use the project ID from Clarity settings, like abcd1234ef.',
            'meta_pixel_id.required' => 'Enter the Pixel ID, or switch Meta Pixel off.',
            'ga4_id.required' => 'Enter the Measurement ID, or switch Google Analytics off.',
            'gtm_id.required' => 'Enter the container ID, or switch Tag Manager off.',
            'clarity_id.required' => 'Enter the project ID, or switch Clarity off.',
        ];
    }

    /** @return array<string, mixed> values for the "seo" group */
    public function seoSettings(): array
    {
        $validated = $this->validated();
        $values = [];

        foreach (array_keys(app(SettingService::class)->defaults('seo')) as $key) {
            if (array_key_exists($key, $validated)) {
                $values[$key] = is_string($validated[$key]) ? trim($validated[$key]) : $validated[$key];
            }
        }

        return $values;
    }

    /** @return list<string> */
    public function removeSeoImages(): array
    {
        return array_values(array_intersect((array) $this->input('remove_images', []), config('settings.images.seo', [])));
    }
}
