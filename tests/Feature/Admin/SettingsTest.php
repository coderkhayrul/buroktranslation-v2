<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Mail\SettingsTestMail;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\Setting;
use App\Services\Settings\SettingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class SettingsTest extends AdminTestCase
{
    private function settings(): SettingService
    {
        return app(SettingService::class);
    }

    private function mailForm(array $overrides = []): array
    {
        return array_merge([
            'mailer' => 'smtp', 'host' => 'smtp.example.com', 'port' => '587', 'encryption' => 'tls',
            'username' => 'mailer@example.com', 'password' => 'Sup3r-Secret-Pass',
            'from_address' => 'hello@burok.test', 'from_name' => 'Burok',
            'mailgun_endpoint' => 'api.mailgun.net',
        ], $overrides);
    }

    private function smsForm(array $overrides = []): array
    {
        return array_merge([
            'enabled' => '1', 'driver' => 'twilio', 'api_key' => 'AC123', 'api_secret' => 'twilio-token',
            'sender_id' => '+15005550006', 'custom_method' => 'POST', 'custom_auth' => 'bearer',
            'event_order_placed' => '1', 'event_order_delivered' => '0', 'event_linguist_assigned' => '1',
        ], $overrides);
    }

    public function test_every_settings_page_renders_for_super_admin(): void
    {
        $this->seed(\Database\Seeders\EmailTemplateSeeder::class);
        $this->actingAs($this->admin(), 'admin');

        foreach (['general', 'pricing', 'mail', 'sms', 'tracking', 'notifications', 'email-templates'] as $page) {
            $this->get("/admin/settings/$page")->assertOk();
        }
        $this->get('/admin/settings/email-templates/auth.password_reset/edit')->assertOk()->assertSee('{expire_minutes}');
        $this->get('/admin/settings')->assertRedirect('/admin/settings/general');
    }

    public function test_settings_need_the_settings_permission(): void
    {
        $this->actingAs($this->admin(Role::MANAGER), 'admin');

        $this->get('/admin/settings/general')->assertForbidden();
        $this->put('/admin/settings/pricing', ['certified_page_rate' => '1'])->assertForbidden();
        $this->post('/admin/settings/mail/test', ['test_email' => 'a@b.test'])->assertForbidden();
        $this->get('/admin')->assertDontSee('id="sbSettings"', false);
    }

    public function test_pricing_defaults_and_normalised_saving(): void
    {
        $this->assertSame('22.00', $this->settings()->get('pricing.certified_page_rate'));
        $this->assertSame(50, $this->settings()->get('pricing.rush_surcharge_percent'));

        $this->actingAs($this->admin(), 'admin')->put('/admin/settings/pricing', [
            'certified_page_rate' => '24.5', 'standard_word_rate' => '0.0850', 'standard_minimum' => '25',
            'rush_surcharge_percent' => '60', 'notarization_fee' => '19.95', 'apostille_fee' => '89', 'printed_copy_shipping_fee' => '14.95', 'shipping_overnight_fee' => '39.95', 'shipping_international_fee' => '59.95',
        ])->assertRedirect('/admin/settings/pricing')->assertSessionHasNoErrors();

        $this->assertSame('24.50', $this->settings()->get('pricing.certified_page_rate'));
        $this->assertSame('0.085', $this->settings()->get('pricing.standard_word_rate'));
        $this->assertSame('25.00', $this->settings()->get('pricing.standard_minimum'));
        $this->assertSame(60, $this->settings()->get('pricing.rush_surcharge_percent'));

        $log = ActivityLog::query()->where('event', 'settings.updated')->sole();
        // "25" and "89" normalise to the saved defaults, so they don't count as changes.
        $this->assertSame(['certified_page_rate', 'standard_word_rate', 'rush_surcharge_percent'], $log->properties['changed']);
    }

    public function test_pricing_rejects_bad_amounts(): void
    {
        $this->actingAs($this->admin(), 'admin')->put('/admin/settings/pricing', [
            'certified_page_rate' => '-1', 'standard_word_rate' => 'abc', 'standard_minimum' => '25.123',
            'rush_surcharge_percent' => '900', 'notarization_fee' => '', 'apostille_fee' => '89', 'printed_copy_shipping_fee' => '1',
        ])->assertSessionHasErrors(['certified_page_rate', 'standard_word_rate', 'standard_minimum', 'rush_surcharge_percent', 'notarization_fee']);
    }

    public function test_mail_credentials_are_encrypted_kept_when_blank_and_never_rendered(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->put('/admin/settings/mail', $this->mailForm())->assertSessionHasNoErrors();

        $raw = DB::table('settings')->where(['group' => 'mail', 'key' => 'password'])->first();
        $this->assertNull($raw->value);
        $this->assertStringNotContainsString('Sup3r-Secret-Pass', (string) $raw->encrypted_value);
        $this->assertSame('Sup3r-Secret-Pass', $this->settings()->get('mail.password'));

        // Cached copy holds ciphertext only.
        $this->assertStringNotContainsString('Sup3r-Secret-Pass', serialize(cache()->get(config('settings.cache_key'))));

        // Blank password keeps the saved one; the page never shows it.
        $this->put('/admin/settings/mail', $this->mailForm(['password' => '', 'host' => 'smtp2.example.com']))->assertSessionHasNoErrors();
        $this->assertSame('Sup3r-Secret-Pass', $this->settings()->get('mail.password'));
        $this->get('/admin/settings/mail')->assertOk()->assertDontSee('Sup3r-Secret-Pass')->assertSee('Leave blank to keep the saved value');

        // Removing it.
        $this->put('/admin/settings/mail', $this->mailForm(['password' => '', 'clear_secrets' => ['password']]));
        $this->assertNull($this->settings()->get('mail.password'));

        $this->assertStringNotContainsString('Sup3r-Secret-Pass', ActivityLog::query()->pluck('properties')->toJson());
    }

    public function test_runtime_mail_config_comes_from_settings(): void
    {
        $this->actingAs($this->admin(), 'admin')->put('/admin/settings/mail', $this->mailForm(['encryption' => 'ssl', 'port' => '465']));

        app()->forgetInstance('mail.manager');
        app('mail.manager');

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.com', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('Sup3r-Secret-Pass', config('mail.mailers.smtp.password'));
        $this->assertSame('hello@burok.test', config('mail.from.address'));
    }

    public function test_provider_credentials_are_required_for_the_chosen_mailer(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->put('/admin/settings/mail', $this->mailForm(['mailer' => 'postmark']))
            ->assertSessionHasErrors('postmark_token');
    }

    public function test_send_test_email(): void
    {
        Mail::fake();
        $this->actingAs($this->admin(), 'admin');

        $this->post('/admin/settings/mail/test', ['test_email' => 'qa@burok.test'])
            ->assertRedirect('/admin/settings/mail')->assertSessionHas('status');

        Mail::assertSent(SettingsTestMail::class, fn (SettingsTestMail $mail): bool => $mail->hasTo('qa@burok.test'));
        $this->assertDatabaseHas('activity_logs', ['event' => 'settings.mail_test_sent']);

        $this->post('/admin/settings/mail/test', ['test_email' => 'not-an-email'])->assertSessionHasErrors('test_email');
    }

    public function test_send_test_email_reports_a_missing_package(): void
    {
        Mail::fake();
        $this->actingAs($this->admin(), 'admin')->put('/admin/settings/mail', $this->mailForm(['mailer' => 'postmark', 'postmark_token' => 'pm-token']));

        $this->post('/admin/settings/mail/test', ['test_email' => 'qa@burok.test'])->assertSessionHas('test_error');
        Mail::assertNothingSent();
    }

    public function test_sms_settings_and_twilio_test_send(): void
    {
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM123'], 201)]);
        $this->actingAs($this->admin(), 'admin');

        $this->put('/admin/settings/sms', $this->smsForm())->assertSessionHasNoErrors();
        $this->assertFalse($this->settings()->get('sms.event_order_delivered'));
        $this->assertStringNotContainsString('twilio-token', (string) DB::table('settings')->where('key', 'api_secret')->value('encrypted_value'));

        $this->post('/admin/settings/sms/test', ['test_phone' => '+1 (800) 555-0199'])
            ->assertSessionHas('status', 'Test SMS sent to +18005550199. Message ID: SM123.');

        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.twilio.com/2010-04-01/Accounts/AC123/Messages.json'
            && $request['To'] === '+18005550199'
            && $request['From'] === '+15005550006'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('AC123:twilio-token')));
    }

    public function test_custom_http_sms_driver_and_failures(): void
    {
        Http::fake(['sms.example.com/*' => Http::response(['error' => 'bad key'], 401)]);
        $this->actingAs($this->admin(), 'admin');

        $this->put('/admin/settings/sms', $this->smsForm([
            'driver' => 'custom_http', 'custom_url' => 'https://sms.example.com/send', 'custom_to_param' => 'msisdn',
            'custom_message_param' => 'text', 'custom_sender_param' => 'sender', 'sender_id' => 'Burok',
        ]))->assertSessionHasNoErrors();

        $this->post('/admin/settings/sms/test', ['test_phone' => '+447700900123'])->assertSessionHas('test_error');

        Http::assertSent(fn ($request): bool => $request['msisdn'] === '+447700900123' && $request['sender'] === 'Burok' && $request->hasHeader('Authorization', 'Bearer AC123'));
        $this->assertDatabaseHas('activity_logs', ['event' => 'settings.sms_test_failed']);
    }

    public function test_custom_sms_url_must_be_https_and_sms_off_blocks_tests(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->put('/admin/settings/sms', $this->smsForm(['driver' => 'custom_http', 'custom_url' => 'http://sms.example.com']))
            ->assertSessionHasErrors('custom_url');

        $this->put('/admin/settings/sms', $this->smsForm(['enabled' => '0']))->assertSessionHasNoErrors();
        $this->post('/admin/settings/sms/test', ['test_phone' => '+18005550199'])
            ->assertSessionHas('test_error', 'SMS is switched off in System -> Settings -> SMS.');
    }

    public function test_test_sends_are_rate_limited(): void
    {
        Mail::fake();
        $this->actingAs($this->admin(), 'admin');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/settings/mail/test', ['test_email' => 'qa@burok.test']);
        }

        $this->post('/admin/settings/mail/test', ['test_email' => 'qa@burok.test'])->assertSessionHasErrors('email');
    }

    public function test_general_settings_upload_and_frontend_output(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin(), 'admin');

        $this->put('/admin/settings/general', [
            'site_name' => 'Burok Translations', 'support_phone' => '+1 (212) 555-0100', 'support_email' => 'help@burok.test',
            'support_hours' => 'Open 7 days', 'office_address' => '1 Main St', 'social_linkedin' => 'https://linkedin.com/company/burok',
            'footer_copyright' => 'Burok LLC.', 'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])->assertSessionHasNoErrors();

        $logo = $this->settings()->get('general.logo');
        $this->assertStringStartsWith('settings/', $logo);
        $this->assertStringNotContainsString('logo.png', $logo);
        Storage::disk('public')->assertExists($logo);

        $this->get('/login')->assertOk()
            ->assertSee('href="tel:+12125550100"', false)
            ->assertSee('help@burok.test')
            ->assertSee('Open 7 days')
            ->assertSee('https://linkedin.com/company/burok')
            ->assertDontSee('aria-label="Facebook"', false)
            ->assertSee('Burok LLC.')
            ->assertSee(Storage::disk('public')->url($logo));

        // Replacing the logo removes the old file.
        $this->put('/admin/settings/general', ['site_name' => 'Burok Translations', 'remove_images' => ['logo']]);
        Storage::disk('public')->assertMissing($logo);
    }

    public function test_svg_and_oversized_uploads_are_refused(): void
    {
        $this->actingAs($this->admin(), 'admin')->put('/admin/settings/general', [
            'site_name' => 'Burok',
            'logo' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'),
            'favicon' => UploadedFile::fake()->image('icon.png')->size(2048),
        ])->assertSessionHasErrors(['logo', 'favicon']);
    }

    public function test_tracking_and_seo_settings_drive_the_public_head(): void
    {
        $this->actingAs($this->admin(), 'admin')->put('/admin/settings/tracking', [
            'gtm_enabled' => '1', 'gtm_id' => 'GTM-ABC1234', 'ga4_enabled' => '0', 'ga4_id' => 'G-OLD12345',
            'meta_pixel_enabled' => '0', 'clarity_enabled' => '1', 'clarity_id' => 'abcd1234ef',
            'meta_title' => 'Default title here', 'meta_description' => 'Default description here.', 'robots' => 'noindex, nofollow',
        ])->assertSessionHasNoErrors();

        app()->forgetInstance(SettingService::class);
        $this->app['env'] = 'production';

        // A page that sets no title, description or robots of its own.
        $html = (string) $this->blade("@extends('layouts.frontend')");

        $this->assertStringContainsString('"GTM-ABC1234"', $html);
        $this->assertStringContainsString('clarity.ms/tag/', $html);
        $this->assertStringNotContainsString('G-OLD12345', $html);
        $this->assertStringContainsString('<title>Default title here</title>', $html);
        $this->assertStringContainsString('content="noindex, nofollow"', $html);
        $this->assertStringContainsString('Default description here.', $html);

        // Page-level values still win (sign-in pages are noindex).
        $this->get('/login')->assertSee('content="noindex, follow"', false)->assertSee('GTM-ABC1234');

        $this->app['env'] = 'testing';
        $this->assertStringNotContainsString('GTM-ABC1234', (string) $this->blade("@extends('layouts.frontend')"));
    }

    public function test_enabled_tracker_needs_a_valid_id(): void
    {
        $this->actingAs($this->admin(), 'admin')->put('/admin/settings/tracking', [
            'ga4_enabled' => '1', 'ga4_id' => '', 'gtm_enabled' => '1', 'gtm_id' => 'UA-123',
            'meta_title' => 'T', 'meta_description' => 'D', 'robots' => 'index, follow',
        ])->assertSessionHasErrors(['ga4_id', 'gtm_id']);
    }

    public function test_notification_settings(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->put('/admin/settings/notifications', [
            'admin_recipients' => "Orders@Burok.test, ops@burok.test\norders@burok.test",
            'order_placed_admin_email' => '0',
        ])->assertSessionHasNoErrors();

        $this->assertSame("orders@burok.test\nops@burok.test", $this->settings()->get('notifications.admin_recipients'));
        $this->assertFalse($this->settings()->get('notifications.order_placed_admin_email'));

        $this->put('/admin/settings/notifications', ['admin_recipients' => 'nope'])->assertSessionHasErrors('admin_recipients');
    }

    public function test_settings_cache_is_flushed_on_save(): void
    {
        $this->assertSame('19.95', $this->settings()->get('pricing.notarization_fee'));
        $this->assertTrue(cache()->has(config('settings.cache_key')));

        $this->actingAs($this->admin(), 'admin')->put('/admin/settings/pricing', [
            'certified_page_rate' => '22', 'standard_word_rate' => '0.08', 'standard_minimum' => '25', 'rush_surcharge_percent' => '50',
            'notarization_fee' => '21', 'apostille_fee' => '89', 'printed_copy_shipping_fee' => '14.95', 'shipping_overnight_fee' => '39.95', 'shipping_international_fee' => '59.95',
        ]);

        app()->forgetInstance(SettingService::class);
        $this->assertSame('21.00', $this->settings()->get('pricing.notarization_fee'));
    }
}
