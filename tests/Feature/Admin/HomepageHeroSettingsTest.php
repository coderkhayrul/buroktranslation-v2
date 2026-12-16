<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AdminPermission;
use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\Linguist;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use App\Services\Settings\SettingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Settings -> Homepage: the homepage hero is edited in the admin panel and shown on the website. */
class HomepageHeroSettingsTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /** @return array<string, mixed> */
    private function form(array $overrides = []): array
    {
        return [
            'hero_badge' => 'Now with 12-hour delivery',
            'hero_title' => 'Translations that get you there faster.',
            'hero_highlight' => 'get you there',
            'hero_lead' => 'Certified translations in :languages+ languages from :price per page.',
            'cta_primary_label' => 'Order now',
            'cta_primary_url' => '/order',
            'cta_secondary_label' => 'See prices',
            'cta_secondary_url' => '/pricing',
            'rating_enabled' => '1',
            'rating_label' => 'happy customers',
            'point_1' => 'From :price a page',
            'point_2' => 'Accepted by USCIS',
            'point_3' => 'Free changes',
            'trust_1_icon' => 'fa-stamp', 'trust_1_title' => 'Notarized', 'trust_1_text' => 'on request',
            'trust_2_icon' => 'fa-shield-halved', 'trust_2_title' => 'Guaranteed', 'trust_2_text' => 'acceptance',
            'trust_3_icon' => 'fa-lock', 'trust_3_title' => 'Private', 'trust_3_text' => '& encrypted',
            'trust_4_icon' => 'fa-headset', 'trust_4_title' => 'People', 'trust_4_text' => 'not bots',
            'hero_image_alt' => 'A translator at work',
            ...$overrides,
        ];
    }

    public function test_the_homepage_shows_the_default_hero_until_it_is_edited(): void
    {
        $html = $this->get('/')->assertOk();

        $html->assertSee('<h1 class="hero-title" data-hero="2">Certified translations, accepted wherever you&#039;re headed.</h1>', false)
            ->assertSee('<a href="'.url('/order').'" class="btn btn-brand btn-lg">Start your order</a>', false)
            ->assertSee('<a href="#quote" class="btn btn-outline-ink btn-lg"><i class="fa-solid fa-calculator"></i>Get a free quote</a>', false)
            ->assertSee('<strong>ATA member</strong>Since 2014', false)
            ->assertSee('<strong>Encrypted</strong>&amp; confidential', false)
            ->assertSee('100% USCIS acceptance')
            ->assertSee('class="doc-stage"', false)      // the animated preview
            ->assertDontSee('class="hero-badge"', false)
            ->assertDontSee('class="hero-media"', false);
    }

    public function test_an_admin_edits_the_hero_and_the_homepage_shows_it(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->get(route('admin.settings.homepage.edit'))->assertOk()
            ->assertSee('action="'.route('admin.settings.homepage.update').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Default: /order');

        $this->put(route('admin.settings.homepage.update'), $this->form(['hero_image' => UploadedFile::fake()->image('hero.jpg', 1200, 900)]))
            ->assertRedirect(route('admin.settings.homepage.edit'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Homepage hero saved.');

        $image = app(SettingService::class)->get('homepage.hero_image');
        $this->assertStringStartsWith('settings/', $image);
        $this->assertStringNotContainsString('hero.jpg', $image); // random name
        Storage::disk('public')->assertExists($image);
        $this->assertTrue(ActivityLog::query()->where('event', 'settings.updated')->exists());

        // A review so the rating shows with the custom label.
        $order = Order::factory()->create(['status' => OrderStatus::Delivered]);
        (new Review(['rating' => 5, 'title' => 'Great', 'body' => 'Fast.']))->forceFill(['order_id' => $order->id, 'author_name' => 'Sofia R.', 'status' => 'approved'])->save();

        $html = $this->get('/')->assertOk();
        $html->assertSee('<span class="hero-badge" data-hero="1"><i class="fa-solid fa-circle-check"></i>Now with 12-hour delivery</span>', false)
            ->assertSee('<h1 class="hero-title" data-hero="2">Translations that <span class="hero-hl">get you there</span> faster.</h1>', false)
            ->assertSee('from $22 per page.', false)                      // :price filled from Pricing settings
            ->assertSee('<a href="'.url('/order').'" class="btn btn-brand btn-lg">Order now</a>', false)
            ->assertSee('<a href="'.url('/pricing').'" class="btn btn-outline-ink btn-lg"><i class="fa-solid fa-calculator"></i>See prices</a>', false)
            ->assertSee('<strong>5.0</strong> from 1 happy customer', false)
            ->assertSee('<li><i class="fa-solid fa-circle-check"></i>From $22 a page</li>', false)
            ->assertSee('<i class="fa-solid fa-stamp"></i><span><strong>Notarized</strong>on request</span>', false)
            ->assertSee('<strong>Private</strong>&amp; encrypted', false)
            ->assertSee('<img src="'.Storage::disk('public')->url($image).'" alt="A translator at work"', false)
            ->assertDontSee('class="doc-stage"', false)
            ->assertDontSee('<a href="#quote" class="btn btn-outline-ink btn-lg">', false); // the default second button was replaced

        // Removing the image brings the animated preview back and deletes the file.
        $this->put(route('admin.settings.homepage.update'), $this->form(['remove_images' => ['hero_image']]))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($image);
        $this->get('/')->assertSee('class="doc-stage"', false)->assertDontSee('class="hero-media"', false);
    }

    public function test_blank_optional_fields_fall_back_and_cleared_ones_hide(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->put(route('admin.settings.homepage.update'), $this->form([
            'hero_badge' => '', 'hero_highlight' => '', 'cta_secondary_label' => '', 'cta_secondary_url' => '',
            'rating_enabled' => '0', 'rating_label' => '', 'point_2' => '', 'trust_4_title' => '', 'trust_4_text' => '',
        ]))->assertSessionHasNoErrors();

        $order = Order::factory()->create(['status' => OrderStatus::Delivered]);
        (new Review(['rating' => 5, 'title' => 'Great', 'body' => 'Fast.']))->forceFill(['order_id' => $order->id, 'author_name' => 'Sofia R.', 'status' => 'approved'])->save();

        $this->get('/')->assertOk()
            ->assertSee('<h1 class="hero-title" data-hero="2">Translations that get you there faster.</h1>', false)
            ->assertDontSee('class="hero-badge"', false)
            ->assertDontSee('class="hero-rating"', false)                 // switched off
            ->assertDontSee('btn btn-outline-ink btn-lg"><i class="fa-solid fa-calculator">', false) // second button cleared
            ->assertSee('100% USCIS acceptance')                          // blank point -> default
            ->assertSee('<strong>Human support</strong>24 hours a day', false); // blank badge -> default
    }

    public function test_validation(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->from(route('admin.settings.homepage.edit'))->put(route('admin.settings.homepage.update'), $this->form([
            'hero_title' => '',
            'hero_highlight' => 'not in the title',
            'cta_primary_url' => 'javascript:alert(1)',
            'cta_secondary_url' => '//evil.example',
            'trust_1_icon' => 'fa-skull" onclick="x',
            'hero_lead' => str_repeat('a', 321),
            'hero_image' => UploadedFile::fake()->create('hero.svg', 10, 'image/svg+xml'),
        ]))->assertRedirect(route('admin.settings.homepage.edit'))
            ->assertSessionHasErrors(['hero_title', 'cta_primary_url', 'cta_secondary_url', 'trust_1_icon', 'hero_lead', 'hero_image']);

        $this->put(route('admin.settings.homepage.update'), $this->form(['hero_highlight' => 'not in the title']))->assertSessionHasErrors('hero_highlight');
        $this->put(route('admin.settings.homepage.update'), $this->form(['cta_secondary_url' => '']))->assertSessionHasErrors('cta_secondary_url');
        $this->put(route('admin.settings.homepage.update'), $this->form(['cta_primary_url' => 'http://insecure.example']))->assertSessionHasErrors('cta_primary_url');

        foreach (['/order', '#quote', 'https://example.com/landing'] as $ok) {
            $this->put(route('admin.settings.homepage.update'), $this->form(['cta_primary_url' => $ok]))->assertSessionHasNoErrors();
        }

        // Nothing invalid was saved, and the text is escaped on the website.
        $this->put(route('admin.settings.homepage.update'), $this->form(['hero_title' => '<script>alert(1)</script> Fast', 'hero_highlight' => 'Fast']))->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; <span class="hero-hl">Fast</span>', false);
    }

    public function test_only_admins_with_settings_access_can_edit_the_hero(): void
    {
        $this->get(route('admin.settings.homepage.edit'))->assertRedirect(route('admin.login'));
        $this->put(route('admin.settings.homepage.update'), $this->form())->assertRedirect(route('admin.login'));

        foreach (['web' => User::factory()->create(), 'linguist' => Linguist::factory()->create()] as $guard => $who) {
            $this->actingAs($who, $guard)->put(route('admin.settings.homepage.update'), $this->form())->assertRedirect(route('admin.login'));
        }

        $this->actingAs($this->admin(Role::MANAGER), 'admin'); // no settings.manage
        $this->get(route('admin.settings.homepage.edit'))->assertForbidden();
        $this->put(route('admin.settings.homepage.update'), $this->form())->assertForbidden();

        $this->assertNull(app(SettingService::class)->get('homepage.hero_badge'));
        $this->get('/')->assertDontSee('Now with 12-hour delivery');

        $this->actingAs($this->admin(), 'admin')->get(route('admin.settings.general.edit'))->assertOk()
            ->assertSee('href="'.route('admin.settings.homepage.edit').'"', false); // tab and sidebar link
    }
}
