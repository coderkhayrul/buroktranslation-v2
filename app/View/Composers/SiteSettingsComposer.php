<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Services\Pricing\Money;
use App\Services\Seo\SchemaService;
use App\Services\Settings\SettingService;
use Illuminate\View\View;

/**
 * Gives the page layouts (and the partials they include) $site, $seo, $tracking,
 * $prices (display prices from Settings -> Pricing) and $siteSchema (Organization + WebSite JSON-LD).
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

        $pricing = $this->settings->group('pricing');
        $rate = fn (string $key): string => Money::displayPrice((string) $pricing[$key]);

        return [
            'site' => $site,
            'seo' => $seo,
            'prices' => [
                'certified' => $rate('certified_page_rate'),
                'standard' => $rate('standard_word_rate'),
                'notarization' => $rate('notarization_fee'),
                'apostille' => $rate('apostille_fee'),
                'minimum' => $rate('standard_minimum'),
                'printed_copy' => $rate('printed_copy_shipping_fee'),
                'overnight' => $rate('shipping_overnight_fee'),
                'international' => $rate('shipping_international_fee'),
                'rush_percent' => (int) $pricing['rush_surcharge_percent'],
            ],
            // Numbers for page scripts (pricing.js, service.js) as window.burokPricing.
            'pricingConfig' => [
                'page' => (float) $pricing['certified_page_rate'],
                'word' => (float) $pricing['standard_word_rate'],
                'minStandard' => (float) $pricing['standard_minimum'],
                'rush' => (int) $pricing['rush_surcharge_percent'] / 100,
                'notary' => (float) $pricing['notarization_fee'],
                'apostille' => (float) $pricing['apostille_fee'],
                'orderUrl' => url('/order'),
            ],
            'siteSchema' => SchemaService::encode($this->siteSchema($site, $seo)),
            'tracking' => [
                'gtm_id' => $tracking['gtm_enabled'] ? $tracking['gtm_id'] : null,
                'ga4_id' => $tracking['ga4_enabled'] ? $tracking['ga4_id'] : null,
                'meta_pixel_id' => $tracking['meta_pixel_enabled'] ? $tracking['meta_pixel_id'] : null,
                'clarity_id' => $tracking['clarity_enabled'] ? $tracking['clarity_id'] : null,
            ],
        ];
    }

    /**
     * Organization and WebSite JSON-LD for every public page.
     *
     * @param  array<string, mixed>  $site
     * @param  array<string, mixed>  $seo
     * @return array<string, mixed>
     */
    private function siteSchema(array $site, array $seo): array
    {
        $home = url('/');

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'Organization',
                    '@id' => $home.'#organization',
                    'name' => $site['site_name'],
                    'url' => $home,
                    'logo' => $site['logo_url'] ?? asset('frontend/img/icon-512.png'),
                    'email' => $site['support_email'] ?: null,
                    'telephone' => $site['support_phone'] ?: null,
                    'address' => $site['office_address'] ? ['@type' => 'PostalAddress', 'streetAddress' => $site['office_address']] : null,
                    'sameAs' => array_values(array_column($site['socials'], 'url')) ?: null,
                ]),
                [
                    '@type' => 'WebSite',
                    '@id' => $home.'#website',
                    'name' => $site['site_name'],
                    'url' => $home,
                    'description' => $seo['meta_description'],
                    'publisher' => ['@id' => $home.'#organization'],
                ],
            ],
        ];
    }
}
