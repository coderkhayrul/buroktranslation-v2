<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Role;
use App\Models\User;
use App\Notifications\Auth\ResetPasswordNotification;
use Illuminate\Support\Facades\Notification;

class AdminAuthTest extends AdminTestCase
{
    public function test_admin_can_log_in_and_reach_the_dashboard(): void
    {
        $admin = $this->admin(attributes: ['email' => 'boss@burok.test']);

        $this->post('/admin/login', ['email' => 'boss@burok.test', 'password' => 'Password123456'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
        $this->get('/admin')->assertOk()->assertSee('Admins and roles');
        $this->assertDatabaseHas('activity_logs', ['event' => 'login.succeeded', 'causer_id' => $admin->id, 'causer_type' => $admin->getMorphClass()]);
    }

    public function test_deactivated_admin_cannot_log_in(): void
    {
        $this->admin(attributes: ['email' => 'old@burok.test', 'is_active' => false]);

        $this->post('/admin/login', ['email' => 'old@burok.test', 'password' => 'Password123456'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');
        $this->assertDatabaseHas('activity_logs', ['event' => 'login.blocked']);
    }

    public function test_admin_deactivated_mid_session_is_signed_out(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->get('/admin')->assertOk();

        $admin->forceFill(['is_active' => false])->save();

        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_guards_are_isolated(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer, 'web')->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/linguist')->assertRedirect(route('linguist.login'));

        // A customer password never works on the admin login.
        $this->post('/admin/login', ['email' => $customer->email, 'password' => 'Password123'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_signed_in_admin_is_redirected_away_from_admin_login(): void
    {
        $this->actingAs($this->admin(), 'admin')->get('/admin/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_password_reset_uses_the_admin_broker_and_link(): void
    {
        Notification::fake();
        $admin = $this->admin();

        $this->post('/admin/forgot-password', ['email' => $admin->email])->assertSessionHas('status');

        Notification::assertSentTo($admin, ResetPasswordNotification::class, function (ResetPasswordNotification $n) use ($admin): bool {
            $this->assertStringContainsString('/admin/reset-password/', $n->toMail($admin)->actionUrl);

            // Staff passwords need 12+ characters.
            $this->post('/admin/reset-password', ['token' => $n->token, 'email' => $admin->email, 'password' => 'Short123', 'password_confirmation' => 'Short123'])
                ->assertSessionHasErrors('password');

            $this->post('/admin/reset-password', ['token' => $n->token, 'email' => $admin->email, 'password' => 'LongerSecret2026', 'password_confirmation' => 'LongerSecret2026'])
                ->assertRedirect(route('admin.login'));

            return true;
        });

        $this->assertDatabaseHas('activity_logs', ['event' => 'password.reset_completed']);
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_login_route_is_rate_limited(): void
    {
        $this->admin(attributes: ['email' => 'boss@burok.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'boss@burok.test', 'password' => 'bad']);
        }

        $this->post('/admin/login', ['email' => 'boss@burok.test', 'password' => 'bad'])
            ->assertStatus(303)
            ->assertSessionHasErrors(['email' => 'Too many attempts. Please try again in 60 seconds.']);
    }
}
