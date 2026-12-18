<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\ErrorPage;
use App\Models\Linguist;
use App\Models\Role;
use App\Models\User;

/** Settings -> Error pages: only admins with settings access edit them, and edits reach the website at once. */
class ErrorPageSettingsTest extends AdminTestCase
{
    /** @return array<string, mixed> */
    private function form(array $overrides = []): array
    {
        return [
            'badge' => 'Lost in translation', 'title' => 'This page has moved', 'message' => 'Try the homepage.',
            'primary_label' => 'Go home', 'primary_url' => '/', 'secondary_label' => 'See prices', 'secondary_url' => '/pricing',
            'icon' => 'fa-language', 'show_support' => '1', 'is_enabled' => '1', ...$overrides,
        ];
    }

    public function test_an_admin_edits_a_page_and_visitors_see_it_at_once(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee("We couldn't find that page"); // now cached
        $this->actingAs($this->admin(), 'admin');

        $this->get(route('admin.settings.error-pages.index'))->assertOk()
            ->assertSeeInOrder(['Sign in required', 'Access denied', 'Page not found', 'Server error', 'Maintenance']);
        $this->get(route('admin.settings.error-pages.edit', 404))->assertOk()
            ->assertSee('name="_token"', false)->assertSee('Default: Page not found')
            ->assertSee('href="'.route('admin.settings.error-pages.index').'"', false); // tab and sidebar link

        $this->put(route('admin.settings.error-pages.update', 404), $this->form())
            ->assertRedirect(route('admin.settings.error-pages.edit', 404))
            ->assertSessionHasNoErrors()->assertSessionHas('status', 'Error page 404 saved.');

        $this->assertTrue(ActivityLog::query()->where('event', 'error_page.updated')->exists());
        $this->get('/no-such-page')->assertNotFound()->assertSee('This page has moved')->assertSee('Lost in translation')->assertSee('See prices');

        // Second button cleared, then the page switched off.
        $this->put(route('admin.settings.error-pages.update', 404), $this->form(['secondary_label' => '', 'secondary_url' => '']))->assertSessionHasNoErrors();
        $this->get('/no-such-page')->assertDontSee('See prices');
        $this->put(route('admin.settings.error-pages.update', 404), $this->form(['is_enabled' => '0']))->assertSessionHasNoErrors();
        $this->get('/no-such-page')->assertSee("We couldn't find that page")->assertDontSee('This page has moved');
        $this->assertSame(1, ErrorPage::query()->count());
    }

    public function test_validation(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $url = route('admin.settings.error-pages.update', 500);

        $this->put($url, $this->form([
            'badge' => '', 'title' => str_repeat('a', 121), 'message' => str_repeat('a', 501), 'primary_label' => '',
            'primary_url' => 'javascript:alert(1)', 'secondary_url' => '//evil.example', 'icon' => 'fa-skull" onclick="x',
        ]))->assertSessionHasErrors(['badge', 'title', 'message', 'primary_label', 'primary_url', 'secondary_url', 'icon']);
        $this->put($url, $this->form(['primary_url' => 'http://insecure.example']))->assertSessionHasErrors('primary_url');
        $this->put($url, $this->form(['secondary_url' => '']))->assertSessionHasErrors('secondary_url');

        $this->assertSame(0, ErrorPage::query()->count());
        $this->put('/admin/settings/error-pages/418', $this->form())->assertNotFound(); // only the five codes
    }

    public function test_only_admins_with_settings_access_can_edit(): void
    {
        $url = route('admin.settings.error-pages.update', 404);
        $this->get(route('admin.settings.error-pages.index'))->assertRedirect(route('admin.login'));
        $this->put($url, $this->form())->assertRedirect(route('admin.login'));

        foreach (['web' => User::factory()->create(), 'linguist' => Linguist::factory()->create()] as $guard => $who) {
            $this->actingAs($who, $guard)->put($url, $this->form())->assertRedirect(route('admin.login'));
        }

        $manager = $this->admin(Role::MANAGER); // no settings.manage
        $this->assertFalse($manager->can('viewAny', ErrorPage::class));
        $this->assertFalse($manager->can('update', new ErrorPage));
        $this->actingAs($manager, 'admin');
        $this->get(route('admin.settings.error-pages.index'))->assertForbidden();
        $this->get(route('admin.settings.error-pages.edit', 404))->assertForbidden();
        $this->put($url, $this->form())->assertForbidden();

        $this->assertSame(0, ErrorPage::query()->count());
    }
}
