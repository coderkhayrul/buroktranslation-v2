<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Enums\ServiceType;
use App\Models\PromoCode;
use App\Services\Pricing\PricingService;
use App\Services\Pricing\QuoteInput;
use App\Services\Settings\SettingService;
use Database\Seeders\PromoCodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;

    private function quote(array $input): \App\Services\Pricing\Quote
    {
        return app(PricingService::class)->quote(QuoteInput::fromArray($input));
    }

    public function test_certified_is_priced_per_page_with_rush(): void
    {
        $quote = $this->quote(['service' => 'certified', 'pages' => 3, 'rush' => true]);

        $this->assertSame([6600, 3300], array_map(fn ($l) => $l->amountCents, $quote->lines));
        $this->assertSame('Translation, 3 pages × $22.00', $quote->lines[0]->label);
        $this->assertSame('Rush delivery (+50%)', $quote->lines[1]->label);
        $this->assertSame(9900, $quote->totalCents);
    }

    public function test_standard_per_word_and_minimum_order(): void
    {
        $small = $this->quote(['service' => 'standard', 'words' => 100]); // 100 × 0.08 = 8.00 < 25
        $this->assertSame(2500, $small->totalCents);
        $this->assertTrue($small->minimumApplied);
        $this->assertSame('Minimum order', $small->lines[0]->note);

        $large = $this->quote(['service' => 'standard', 'words' => 1250, 'rush' => true]); // 100.00 + 50.00
        $this->assertSame(15000, $large->totalCents);
        $this->assertFalse($large->minimumApplied);
    }

    public function test_rush_applies_to_the_minimum_not_the_word_count(): void
    {
        $quote = $this->quote(['service' => 'standard', 'words' => 10, 'rush' => true]);

        $this->assertSame(2500 + 1250, $quote->totalCents);
    }

    public function test_add_ons_and_apostille_includes_notarization(): void
    {
        $notarized = $this->quote(['service' => 'certified', 'pages' => 1, 'notarization' => true, 'printed_copy' => true]);
        $this->assertSame(2200 + 1995 + 1495, $notarized->totalCents);

        $apostille = $this->quote(['service' => 'certified', 'pages' => 1, 'notarization' => true, 'apostille' => true]);
        $this->assertSame(['translation', 'apostille', 'notarization'], array_map(fn ($l) => $l->key, $apostille->lines));
        $this->assertSame(0, $apostille->lines[2]->amountCents);
        $this->assertSame('Included', $apostille->lines[2]->note);
        $this->assertSame(2200 + 8900, $apostille->totalCents);
    }

    public function test_rates_come_from_settings(): void
    {
        app(SettingService::class)->update('pricing', ['certified_page_rate' => '30.00', 'standard_word_rate' => '0.085', 'rush_surcharge_percent' => 100], null);

        $this->assertSame(6000 + 6000, $this->quote(['service' => 'certified', 'pages' => 2, 'rush' => true])->totalCents);
        $this->assertSame(2831, $this->quote(['service' => 'standard', 'words' => 333])->totalCents);
    }

    public function test_percent_promo_from_the_design(): void
    {
        $this->seed(PromoCodeSeeder::class);

        $quote = $this->quote(['service' => 'certified', 'pages' => 2, 'notarization' => true, 'promo_code' => 'welcome10']);

        $this->assertTrue($quote->promo->applied);
        $this->assertSame('WELCOME10 applied: 10% off.', $quote->promo->message);
        $this->assertSame(6395, $quote->subtotalCents);
        $this->assertSame(640, $quote->discountCents); // 639.5 rounds up
        $this->assertSame(5755, $quote->totalCents);
    }

    public function test_promo_rules(): void
    {
        $make = fn (array $attributes): PromoCode => PromoCode::query()->create([
            'code' => 'TEST'.uniqid(), 'discount_type' => DiscountType::Fixed, 'discount_value' => '10.00', 'is_active' => true, ...$attributes,
        ]);
        $check = fn (PromoCode $promo, int $pages = 1) => $this->quote(['service' => 'certified', 'pages' => $pages, 'promo_code' => $promo->code])->promo;

        $this->assertSame("That code isn't valid. Check the spelling and try again.", $this->quote(['service' => 'certified', 'pages' => 1, 'promo_code' => 'NOPE'])->promo->message);
        $this->assertSame("That code isn't valid. Check the spelling and try again.", $check($make(['is_active' => false]))->message);
        $this->assertSame('This code has expired.', $check($make(['expires_at' => now()->subDay()]))->message);
        $this->assertSame("This code isn't active yet.", $check($make(['starts_at' => now()->addDay()]))->message);
        $this->assertSame('This code needs an order of at least $50.00.', $check($make(['min_subtotal' => '50.00']))->message);

        $used = $make(['max_redemptions' => 1]);
        $used->forceFill(['redemptions_count' => 1])->save();
        $this->assertSame('This code has been fully used.', $check($used)->message);

        // Fixed amount never makes the total negative; percent can be capped.
        $big = $make(['discount_value' => '500.00']);
        $quote = $this->quote(['service' => 'certified', 'pages' => 1, 'promo_code' => $big->code]);
        $this->assertSame(0, $quote->totalCents);

        $capped = $make(['discount_type' => DiscountType::Percent, 'discount_value' => '50.00', 'max_discount' => '5.00']);
        $this->assertSame(500, $check($capped, 10)->discountCents);

        // A rejected code leaves the price untouched.
        $this->assertSame(2200, $this->quote(['service' => 'certified', 'pages' => 1, 'promo_code' => 'NOPE'])->totalCents);
    }

    public function test_quote_endpoint_returns_json(): void
    {
        $this->seed(PromoCodeSeeder::class);

        $this->postJson('/quote', ['service' => 'standard', 'words' => 500, 'rush' => true, 'apostille' => true, 'printed_copy' => true, 'promo_code' => 'welcome10'])
            ->assertOk()
            ->assertJsonPath('data.currency', 'USD')
            ->assertJsonPath('data.unit', 'word')
            ->assertJsonPath('data.minimum_applied', false)
            ->assertJsonPath('data.lines.0.amount', '40.00')
            ->assertJsonPath('data.lines.1.amount', '20.00')
            ->assertJsonPath('data.subtotal', '163.95') // 40 + 20 rush + 89 apostille + 0 notarization + 14.95 shipping
            ->assertJsonPath('data.discount', '16.40')  // 10% = 16.395, rounded half up
            ->assertJsonPath('data.total', '147.55')
            ->assertJsonPath('data.total_cents', 14755)
            ->assertJsonPath('data.promo.applied', true);
    }

    public function test_quote_endpoint_validates_input(): void
    {
        $this->postJson('/quote', ['service' => 'express'])->assertUnprocessable()->assertJsonValidationErrors('service');
        $this->postJson('/quote', ['service' => 'certified', 'pages' => 0])->assertJsonValidationErrors('pages');
        $this->postJson('/quote', ['service' => 'standard'])->assertJsonValidationErrors('words');
        $this->postJson('/quote', ['service' => 'certified', 'pages' => 9999])->assertJsonValidationErrors('pages');
        $this->postJson('/quote', ['service' => 'certified', 'pages' => 1, 'promo_code' => "x' OR 1=1"])->assertJsonValidationErrors('promo_code');
    }

    public function test_quote_endpoint_needs_csrf_outside_tests(): void
    {
        // Laravel skips CSRF in tests; check the route is in the "web" group, which enforces it.
        $route = app('router')->getRoutes()->getByName('quote.calculate');
        $this->assertContains('web', $route->gatherMiddleware());
        $this->assertContains('throttle:quote', $route->gatherMiddleware());
    }

    public function test_promo_guessing_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/quote', ['service' => 'certified', 'pages' => 1, 'promo_code' => 'GUESS'.$i])->assertOk();
        }

        $this->postJson('/quote', ['service' => 'certified', 'pages' => 1, 'promo_code' => 'GUESS11'])->assertStatus(429);
        // Plain quotes still work.
        $this->postJson('/quote', ['service' => 'certified', 'pages' => 1])->assertOk();
    }
}
