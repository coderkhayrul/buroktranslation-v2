<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Services\Settings\SettingService;
use Illuminate\View\View;

/**
 * Gives the page layouts (and the partials they include) $site, $seo and $tracking.
 */
class SiteSettingsComposer
{
    /** @var array<string, mixed>|null */
    private ?array $data = null;

    public function __construct(private readonly SettingService $settings) {}

    public function compose(View $view): void
    {
        $view->with($this->data ??= $this->build());
    }

    /** @return array<string, mixed> */
    private function build(): array
    {
        $site = $this->settings->group('general');
        $site['logo_url'] = $this->settings->imageUrl('general.logo');
        $site['logo_light_url'] = $this->settings->imageUrl('general.logo_light', $site['logo_url']);
        $site['favicon_url'] = $this->settings->imageUrl('general.favicon');
        $site['phone_href'] = 'tel:'.preg_replace('/[^\d+]/', '', (string) $site['support_phone']);
        $site['socials'] = array_filter([
            'Facebook' => ['icon' => 'fa-facebook-f', 'url' => $site['social_facebook']],
            'LinkedIn' => ['icon' => 'fa-linkedin-in', 'url' => $site['social_linkedin']],
            'X' => ['icon' => 'fa-x-twitter', 'url' => $site['social_x']],
            'Instagram' => ['icon' => 'fa-instagram', 'url' => $site['social_instagram']],
        ], fn (array $social): bool => filled($social['url']));

        $seo = $this->settings->group('seo');
        $seo['og_image_url'] = $this->settings->imageUrl('seo.og_image', asset('frontend/img/icon-512.png'));

        $tracking = $this->settings->group('tracking');

        return [
            'site' => $site,
            'seo' => $seo,
            'tracking' => [
                'gtm_id' => $tracking['gtm_enabled'] ? $tracking['gtm_id'] : null,
                'ga4_id' => $tracking['ga4_enabled'] ? $tracking['ga4_id'] : null,
                'meta_pixel_id' => $tracking['meta_pixel_enabled'] ? $tracking['meta_pixel_id'] : null,
                'clarity_id' => $tracking['clarity_enabled'] ? $tracking['clarity_id'] : null,
            ],
        ];
    }
}
