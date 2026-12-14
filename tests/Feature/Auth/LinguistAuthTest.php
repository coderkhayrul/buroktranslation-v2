<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\LinguistStatus;
use App\Models\Admin;
use App\Models\Linguist;
use App\Services\Linguist\LinguistAccountService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinguistAuthTest extends TestCase
{
    use RefreshDatabase;

    private function login(Linguist $linguist): \Illuminate\Testing\TestResponse
    {
        return $this->post('/linguist/login', ['email' => $linguist->email, 'password' => 'Password123456']);
    }

    public function test_new_linguists_start_pending_and_see_the_status_page(): void
    {
        $linguist = Linguist::factory()->create();
        $this->assertSame(LinguistStatus::Pending, $linguist->fresh()->status);

        $this->login($linguist)->assertRedirect(route('linguist.dashboard'));
        $this->get('/linguist')->assertRedirect(route('linguist.pending'));
        $this->get('/linguist/application-status')->assertOk()->assertSee('reviewing your application');
    }

    public function test_approved_linguist_reaches_the_dashboard(): void
    {
        $linguist = Linguist::factory()->status(LinguistStatus::Approved)->create();

        $this->login($linguist);
        $this->get('/linguist')->assertRedirect('/linguist/dashboard');
        $this->get('/linguist/dashboard')->assertOk()->assertSee(', '.$linguist->first_name);
        $this->get('/linguist/application-status')->assertRedirect(route('linguist.dashboard'));
    }

    public function test_suspended_linguist_cannot_log_in(): void
    {
        $linguist = Linguist::factory()->status(LinguistStatus::Suspended)->create();

        $this->login($linguist)->assertSessionHasErrors('email');
        $this->assertGuest('linguist');
    }

    public function test_suspension_signs_out_an_active_session_and_is_logged(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $linguist = Linguist::factory()->status(LinguistStatus::Approved)->create();
        $admin = Admin::factory()->create();

        $this->login($linguist);
        $this->get('/linguist/dashboard')->assertOk();

        app(LinguistAccountService::class)->suspend($linguist, $admin, 'Quality review');
        $this->app['auth']->forgetGuards(); // next request reloads the linguist, as a real request would

        $this->get('/linguist')->assertRedirect(route('linguist.login'));
        $this->assertGuest('linguist');
        $this->assertDatabaseHas('activity_logs', ['event' => 'linguist.suspended', 'category' => 'security']);
    }

    public function test_status_is_not_mass_assignable(): void
    {
        $linguist = Linguist::query()->create([
            'first_name' => 'A', 'last_name' => 'B', 'email' => 'a@b.test', 'password' => 'x', 'status' => 'approved',
        ]);

        $this->assertSame(LinguistStatus::Pending, $linguist->fresh()->status);
    }
}
