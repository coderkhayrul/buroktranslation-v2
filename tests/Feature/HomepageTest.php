<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Admin;
use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\Language;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Review;
use App\Services\Settings\SettingService;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\HomepageContentSeeder;
use Database\Seeders\LanguageSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([LanguageSeeder::class, DocumentTypeSeeder::class, HomepageContentSeeder::class]);
    }

    private function review(array $attributes): Review
    {
        $order = Order::factory()->create(['status' => OrderStatus::Delivered]);
        $review = new Review(['rating' => 5, 'title' => 'Great', 'body' => 'Fast and accepted by USCIS.']);
        $review->forceFill(['order_id' => $order->id, 'author_name' => 'Sofia R.', 'status' => 'approved', ...$attributes])->save();

        return $review;
    }

    public function test_homepage_renders_database_content(): void
    {
        $this->review(['is_featured' => true, 'body' => 'Uploaded at night, PDF by breakfast.']);
        $this->review(['is_featured' => false, 'rating' => 4, 'body' => 'Not featured text']);
        $this->review(['status' => 'hidden', 'is_featured' => false, 'rating' => 1, 'body' => 'Hidden review text']);
        Faq::query()->create(['question' => 'Only on the FAQ page?', 'answer' => 'Yes', 'show_on_homepage' => false]);
        CmsPage::query()->create(['type' => 'use_case', 'title' => 'Draft case', 'slug' => 'draft-case', 'status' => 'draft']);

        $response = $this->get('/')->assertOk();

        // Hero rating from published reviews only (5 + 4 -> 4.5 from 2).
        $response->assertSee('<strong>4.5</strong> from 2 verified reviews', false)
            ->assertSee('2 customers rated us 4.5 out of 5');

        // Languages: popular chips plus searchable extras, and the calculator options.
        $response->assertSee('Español')->assertSee('العربية')
            ->assertSee('data-lang-extra', false)
            ->assertSee('<option value="Spanish" selected>Spanish</option>', false)
            ->assertSee('<option value="English" selected>English</option>', false)
            ->assertSee('80+ languages');

        // Featured document types and use-case tabs (published only).
        $response->assertSee('doc-link', false)->assertSee('USCIS, visas and residency')
            ->assertSee('Green card, citizenship and visa applications')
            ->assertSee(e(route('order', ['service' => 'certified', 'purpose' => 'immigration'])), false)
            ->assertDontSee('Draft case');

        // Reviews: featured only.
        $response->assertSee('Uploaded at night, PDF by breakfast.')
            ->assertDontSee('Not featured text')->assertDontSee('Hidden review text');

        // Homepage FAQs + FAQPage JSON-LD, Organization/WebSite JSON-LD.
        $response->assertSee('Will USCIS accept your translations?')->assertDontSee('Only on the FAQ page?')
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"@type":"WebSite"', false);

        $response->assertSee('action="'.route('newsletter.store').'"', false);
    }

    public function test_prices_follow_settings_everywhere(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        app(SettingService::class)->update('pricing', ['certified_page_rate' => '24.95', 'standard_word_rate' => '0.10', 'notarization_fee' => '25.00', 'rush_surcharge_percent' => 60], Admin::factory()->create());

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<span class="amount">$24.95</span>', $html);
        $this->assertStringContainsString('<span class="amount">$0.10</span>', $html);
        $this->assertStringContainsString('from $24.95 per page', $html);           // navbar
        $this->assertStringContainsString('$24.95<small>/page</small>', $html);     // mobile sheet
        $this->assertStringContainsString('+$25</span>', $html);
        $this->assertStringContainsString('+60%', $html);
        $this->assertStringContainsString('"certified":24.95', html_entity_decode($html));
        $this->assertStringNotContainsString('$22', $html);
    }

    public function test_sections_without_content_are_hidden(): void
    {
        CmsPage::query()->delete();
        Faq::query()->delete();
        Language::query()->update(['is_active' => false]);

        $this->get('/')->assertOk()
            ->assertDontSee('id="use-cases"', false)
            ->assertDontSee('id="faq"', false)
            ->assertDontSee('id="reviews"', false)
            ->assertDontSee('hero-rating', false)
            ->assertDontSee('FAQPage', false);
    }

    public function test_tracking_scripts_follow_their_toggles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        app(SettingService::class)->update('tracking', [
            'meta_pixel_enabled' => true, 'meta_pixel_id' => '123456789012345',
            'ga4_enabled' => true, 'ga4_id' => 'G-ABC123XYZ',
            'gtm_enabled' => false, 'gtm_id' => 'GTM-OFF1234',
            'clarity_enabled' => true, 'clarity_id' => 'abcd1234ef',
        ], Admin::factory()->create());
        app()->forgetInstance(SettingService::class);
        $this->app['env'] = 'production';

        $this->get('/')->assertOk()
            ->assertSee("fbq('init',\"123456789012345\")", false)
            ->assertSee('facebook.com/tr?id=123456789012345', false)
            ->assertSee('gtag/js?id=G-ABC123XYZ', false)
            ->assertSee('clarity.ms/tag/', false)
            ->assertDontSee('GTM-OFF1234', false);

        $this->app['env'] = 'testing';
        $this->get('/')->assertDontSee('G-ABC123XYZ', false);
    }

    public function test_newsletter_subscription(): void
    {
        $this->postJson('/newsletter', ['email' => 'Sofia@Example.com'])->assertOk()->assertJsonStructure(['message']);
        $this->postJson('/newsletter', ['email' => 'sofia@example.com'])->assertOk();
        $this->assertSame(1, NewsletterSubscriber::query()->count());
        $this->assertSame('sofia@example.com', NewsletterSubscriber::query()->value('email'));

        $this->postJson('/newsletter', ['email' => 'not-an-email'])->assertJsonValidationErrors('email');
        $this->postJson('/newsletter', ['email' => 'bot@example.com', 'website' => 'x'])->assertJsonValidationErrors('website');
        $this->assertSame(1, NewsletterSubscriber::query()->count());

        // Rate limited per visitor.
        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/newsletter', ['email' => "u{$i}@example.com"]);
        }
        $this->postJson('/newsletter', ['email' => 'late@example.com'])->assertStatus(429);
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(HomepageContentSeeder::class);

        $this->assertSame(5, CmsPage::query()->where('type', 'use_case')->count());
        $this->assertSame(6, Faq::query()->homepage()->count());
    }
}
