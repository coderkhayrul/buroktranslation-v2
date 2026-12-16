<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

/** Settings -> Homepage: the homepage hero (texts, buttons, points, trust badges, image). */
class UpdateHomepageSettingsRequest extends SettingsRequest
{
    /** Font Awesome icons offered for the trust badges. */
    public const TRUST_ICONS = [
        'fa-award' => 'Award',
        'fa-shield-halved' => 'Shield',
        'fa-lock' => 'Lock',
        'fa-headset' => 'Headset',
        'fa-stamp' => 'Stamp',
        'fa-certificate' => 'Certificate',
        'fa-clock' => 'Clock',
        'fa-bolt' => 'Lightning',
        'fa-globe' => 'Globe',
        'fa-language' => 'Languages',
        'fa-star' => 'Star',
        'fa-circle-check' => 'Check',
        'fa-users' => 'People',
        'fa-truck-fast' => 'Delivery',
    ];

    public function group(): string
    {
        return 'homepage';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        // A site path (/order), an anchor on the homepage (#quote) or a full https:// link; never javascript: or //host.
        $link = ['nullable', 'string', 'max:255', 'regex:/^(\/(?![\/\\\\])[^\s]*|#[A-Za-z][\w\-]*|https:\/\/[^\s]+)$/'];
        $text = fn (int $max): array => ['nullable', 'string', "max:$max"];

        $rules = [
            'hero_badge' => $text(60),
            'hero_title' => ['required', 'string', 'max:120'],
            'hero_highlight' => $text(60),
            'hero_lead' => ['required', 'string', 'max:320'],
            'cta_primary_label' => ['required', 'string', 'max:40'],
            'cta_primary_url' => ['required', ...array_slice($link, 1)],
            'cta_secondary_label' => $text(40),
            'cta_secondary_url' => $link,
            'rating_enabled' => ['nullable', 'boolean'],
            'rating_label' => $text(40),
            'point_1' => $text(60),
            'point_2' => $text(60),
            'point_3' => $text(60),
            'hero_image' => ['nullable', File::types(['png', 'jpg', 'jpeg', 'webp'])->max(2048), 'dimensions:min_width=400,min_height=300,max_width=3000,max_height=3000'],
            'hero_image_alt' => $text(150),
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['string'],
        ];

        foreach (range(1, 4) as $i) {
            $rules["trust_{$i}_icon"] = ['nullable', 'string', Rule::in(array_keys(self::TRUST_ICONS))];
            $rules["trust_{$i}_title"] = $text(40);
            $rules["trust_{$i}_text"] = $text(40);
        }

        return $rules;
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $title = (string) $this->input('hero_title');
            $highlight = trim((string) $this->input('hero_highlight'));

            if ($highlight !== '' && ! str_contains($title, $highlight)) {
                $validator->errors()->add('hero_highlight', 'The highlighted words must appear in the headline exactly as typed.');
            }

            if (filled($this->input('cta_secondary_label')) !== filled($this->input('cta_secondary_url'))) {
                $validator->errors()->add('cta_secondary_url', 'Enter both a label and a link for the second button, or leave both empty.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cta_primary_url.regex' => 'Use a site path like /order, an anchor like #quote, or a full https:// link.',
            'cta_secondary_url.regex' => 'Use a site path like /order, an anchor like #quote, or a full https:// link.',
            'hero_image.dimensions' => 'Use an image between 400 × 300 and 3000 × 3000 pixels.',
            'trust_*_icon.in' => 'Choose an icon from the list.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'hero_title' => 'headline',
            'hero_lead' => 'description',
            'cta_primary_label' => 'main button label',
            'cta_primary_url' => 'main button link',
        ];
    }
}
