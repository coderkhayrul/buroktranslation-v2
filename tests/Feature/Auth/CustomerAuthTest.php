<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\AccountType;
use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\Auth\QueuedVerifyEmail;
use App\Notifications\Auth\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    private function registration(array $overrides = []): array
    {
        return array_merge([
            'account_type' => 'personal',
            'first_name' => 'Maria',
            'last_name' => 'Torres',
            'email' => 'Maria@Example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'terms' => '1',
        ], $overrides);
    }

    public function test_auth_pages_render(): void
    {
        foreach (['/login', '/register', '/forgot-password', '/reset-password/abc'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_personal_customer_can_register_and_must_verify_email(): void
    {
        Notification::fake();

        $this->post('/register', $this->registration())->assertRedirect(route('verification.notice'));

        $user = User::query()->sole();
        $this->assertSame('maria@example.com', $user->email);
        $this->assertSame(AccountType::Personal, $user->account_type);
        $this->assertNull($user->company_name);
        $this->assertAuthenticatedAs($user, 'web');
        Notification::assertSentTo($user, QueuedVerifyEmail::class);

        $this->get('/account')->assertRedirect(route('verification.notice'));
        $this->assertDatabaseHas('activity_logs', ['event' => 'customer.registered', 'category' => 'security']);
    }

    public function test_business_account_requires_company_name(): void
    {
        config(['features.business_accounts' => true]); // switched off by default (config/features.php)
        $this->post('/register', $this->registration(['account_type' => 'business']))->assertSessionHasErrors('company');

        $this->post('/register', $this->registration(['account_type' => 'business', 'company' => 'Meridian Law']))
            ->assertRedirect(route('verification.notice'));

        $this->assertSame('Meridian Law', User::query()->sole()->company_name);
    }

    public function test_registration_enforces_password_rules_and_terms(): void
    {
        $this->post('/register', $this->registration(['password' => 'short', 'password_confirmation' => 'short', 'terms' => null]))
            ->assertSessionHasErrors(['password', 'terms']);
        $this->assertGuest('web');
    }

    public function test_verification_link_unlocks_the_account_area(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->actingAs($user, 'web')->get($url)->assertRedirect(route('account.dashboard', ['verified' => 1]));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get('/account')->assertRedirect('/account/dashboard');
        $this->get('/account/dashboard')->assertOk()->assertSee($user->first_name);
    }

    public function test_customer_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->post('/login', ['email' => 'ANA@example.com', 'password' => 'Password123'])->assertRedirect(route('account.dashboard'));
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest('web');
    }

    public function test_wrong_password_is_rejected_and_logged(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $this->assertDatabaseHas('activity_logs', ['event' => 'login.failed']);
        $this->assertStringNotContainsString('nope', (string) ActivityLog::query()->first()->getRawOriginal('properties'));
    }

    public function test_login_locks_after_five_failures(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'ana@example.com', 'password' => 'wrong'.$i]);
        }

        // Even the right password is refused while locked.
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'Password123'])->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_forgot_password_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->post('/forgot-password', ['email' => $user->email]);
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.com']);

        $known->assertSessionHas('status');
        $this->assertSame(session('status'), $unknown->getSession()->get('status'));
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_customer_can_reset_password_with_emailed_token(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $n) use ($user): bool {
            $this->assertStringContainsString('/reset-password/'.$n->token, $n->toMail($user)->actionUrl);

            $this->post('/reset-password', [
                'token' => $n->token,
                'email' => $user->email,
                'password' => 'NewSecret123',
                'password_confirmation' => 'NewSecret123',
            ])->assertRedirect(route('login'))->assertSessionHas('status');

            return true;
        });

        $this->post('/login', ['email' => $user->email, 'password' => 'NewSecret123'])->assertRedirect(route('account.dashboard'));
    }

    public function test_guests_are_sent_to_the_customer_login(): void
    {
        $this->get('/account')->assertRedirect(route('login'));
    }
}
