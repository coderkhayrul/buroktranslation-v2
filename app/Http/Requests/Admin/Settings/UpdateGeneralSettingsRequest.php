<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

use Illuminate\Validation\Rules\File;

class UpdateGeneralSettingsRequest extends SettingsRequest
{
    public function group(): string
    {
        return 'general';
    }

    public function rules(): array
    {
        // SVG is refused on purpose: it can carry scripts.
        $logo = ['nullable', File::types(['png', 'jpg', 'jpeg', 'webp'])->max(1024), 'dimensions:max_width=2000,max_height=2000'];

        return [
            'site_name' => ['required', 'string', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'logo' => $logo,
            'logo_light' => $logo,
            'favicon' => ['nullable', File::types(['png', 'ico'])->max(512)],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['string'],
            'support_phone' => ['nullable', 'string', 'max:25', 'regex:/^[+()\d\s.\-]{6,25}$/'],
            'support_email' => ['nullable', 'email:rfc', 'max:255'],
            'support_hours' => ['nullable', 'string', 'max:60'],
            'office_address' => ['nullable', 'string', 'max:255'],
            'social_facebook' => ['nullable', 'url:https', 'max:255'],
            'social_linkedin' => ['nullable', 'url:https', 'max:255'],
            'social_x' => ['nullable', 'url:https', 'max:255'],
            'social_instagram' => ['nullable', 'url:https', 'max:255'],
            'footer_copyright' => ['nullable', 'string', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            'support_phone.regex' => 'Use digits, spaces and + ( ) - . only.',
            'social_*.url' => 'Enter the full https:// link.',
            'logo.dimensions' => 'Use an image up to 2000 × 2000 pixels.',
            'logo_light.dimensions' => 'Use an image up to 2000 × 2000 pixels.',
        ];
    }
}
