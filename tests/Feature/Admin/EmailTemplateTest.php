<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\EmailTemplate;
use App\Models\User;
use App\Notifications\Auth\ResetPasswordNotification;
use Database\Seeders\EmailTemplateSeeder;

class EmailTemplateTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EmailTemplateSeeder::class);
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'subject' => 'Reset your {site_name} password now',
            'greeting' => 'Hello {name},',
            'body' => "Line one.\nLink expires in {expire_minutes} minutes.",
            'action_text' => 'Reset it',
            'outro' => 'Thanks.',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_admin_edits_a_template_and_the_email_uses_it(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->put('/admin/settings/email-templates/auth.password_reset', $this->form())
            ->assertRedirect('/admin/settings/email-templates/auth.password_reset/edit');

        $user = User::factory()->create(['first_name' => 'Maria']);
        $mail = (new ResetPasswordNotification('tok123', 'password.reset'))->toMail($user);

        $this->assertSame('Reset your Burok Translation password now', $mail->subject);
        $this->assertSame('Hello Maria,', $mail->greeting);
        $this->assertSame(['Line one.', 'Link expires in 60 minutes.'], $mail->introLines);
        $this->assertSame('Reset it', $mail->actionText);
        $this->assertStringContainsString('/reset-password/tok123', $mail->actionUrl);
        $this->assertDatabaseHas('activity_logs', ['event' => 'email_template.updated']);
    }

    public function test_unknown_placeholders_are_refused(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->put('/admin/settings/email-templates/auth.password_reset', $this->form(['body' => 'Hi {password}']))
            ->assertSessionHasErrors('body');
    }

    public function test_inactive_template_falls_back_to_laravel_text(): void
    {
        EmailTemplate::query()->where('key', 'auth.password_reset')->update(['is_active' => false]);

        $mail = (new ResetPasswordNotification('tok', 'admin.password.reset'))->toMail(\App\Models\Admin::factory()->create());

        $this->assertNotSame('Reset your Burok Translation password', $mail->subject);
        $this->assertStringContainsString('/admin/reset-password/tok', $mail->actionUrl);
    }

    public function test_restore_default_and_html_is_escaped(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->put('/admin/settings/email-templates/auth.verify_email', $this->form(['subject' => 'X', 'body' => '<script>alert(1)</script>', 'greeting' => null]))
            ->assertSessionHasNoErrors();

        $user = User::factory()->unverified()->create();
        $html = (string) (new \App\Notifications\Auth\QueuedVerifyEmail)->toMail($user)->render();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);

        $this->post('/admin/settings/email-templates/auth.verify_email/restore')->assertRedirect();
        $this->assertSame('Confirm your email for {site_name}', EmailTemplate::query()->where('key', 'auth.verify_email')->value('subject'));
    }
}
