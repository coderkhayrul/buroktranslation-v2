<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AdminPermission;
use App\Models\Language;
use App\Models\Permission;
use App\Models\PromoCode;
use App\Models\Role;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Testing\TestResponse;

/** Topbar "Create" menu: real create pages only, filtered by what the signed-in admin may do. */
class AdminCreateMenuTest extends AdminTestCase
{
    /** create route => the store route its form posts to */
    private const STORE = [
        'admin.quotes.create' => 'admin.quotes.store',
        'admin.assignments.create' => 'admin.assignments.store',
        'admin.business-accounts.create' => 'admin.business-accounts.store',
        'admin.tickets.create' => 'admin.tickets.store',
        'admin.promo-codes.create' => 'admin.promo-codes.store',
        'admin.blog.create' => 'admin.blog.store',
        'admin.pages.create' => 'admin.pages.store',
        'admin.faqs.create' => 'admin.faqs.store',
        'admin.languages.create' => 'admin.languages.store',
        'admin.document-types.create' => 'admin.document-types.store',
        'admin.admins.create' => 'admin.admins.store',
        'admin.roles.create' => 'admin.roles.store',
    ];

    public function test_each_role_sees_only_the_create_pages_it_may_open(): void
    {
        $everything = array_values(array_diff(array_keys(self::STORE), ['admin.business-accounts.create'])); // feature off
        $this->assertSame($everything, $this->menu($this->admin()));

        $this->assertSame([
            'admin.quotes.create', 'admin.assignments.create', 'admin.tickets.create', 'admin.promo-codes.create',
            'admin.blog.create', 'admin.pages.create', 'admin.faqs.create', 'admin.languages.create', 'admin.document-types.create',
        ], $this->menu($this->admin(Role::MANAGER))); // admins.view but not admins.manage; not a Super Admin

        $this->assertSame(['admin.quotes.create', 'admin.assignments.create', 'admin.tickets.create'], $this->menu($this->admin(Role::SUPPORT_REVIEWER)));
    }

    public function test_every_link_opens_a_working_csrf_protected_create_form(): void
    {
        config(['features.business_accounts' => true]);

        foreach ([$this->admin(), $this->admin(Role::MANAGER), $this->admin(Role::SUPPORT_REVIEWER)] as $admin) {
            $this->actingAs($admin, 'admin');

            foreach ($this->links($this->get('/admin')) as $route => $href) {
                $this->assertNotSame('#', $href);
                $page = $this->xpath($this->get($href)->assertOk());
                $form = $page->query('//form[@method="POST"][@action="'.route(self::STORE[$route]).'"]');
                $this->assertSame(1, $form->length, "$route has no form posting to ".self::STORE[$route]);
                $this->assertSame(1, $page->query('.//input[@name="_token"]', $form->item(0))->length, "$route form has no CSRF token");
            }
        }
    }

    public function test_submitting_flows_reached_from_the_menu(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $links = $this->links($this->get('/admin'));

        $this->get($links['admin.promo-codes.create'])->assertOk();
        $this->from($links['admin.promo-codes.create'])->post(route('admin.promo-codes.store'), ['code' => 'MENU10', 'discount_type' => 'percent', 'discount_value' => '10', 'is_active' => '1'])
            ->assertRedirect(route('admin.promo-codes.index'))->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertTrue(PromoCode::query()->where('code', 'MENU10')->exists());

        // Invalid input goes back to the create page with errors and saves nothing.
        $this->from($links['admin.languages.create'])->post(route('admin.languages.store'), ['name_en' => '', 'code' => 'Klingon!'])
            ->assertRedirect($links['admin.languages.create'])->assertSessionHasErrors(['name_en', 'code']);
        $this->from($links['admin.languages.create'])->post(route('admin.languages.store'), ['name_en' => 'Bengali', 'name_native' => 'বাংলা', 'code' => 'bn', 'is_active' => '1'])
            ->assertRedirect(route('admin.languages.index'))->assertSessionHasNoErrors();
        $this->assertTrue(Language::query()->where('code', 'bn')->exists());
    }

    public function test_switched_off_business_accounts_stay_out_and_come_back_when_enabled(): void
    {
        $admin = $this->admin();
        $this->assertNotContains('admin.business-accounts.create', $this->menu($admin));

        config(['features.business_accounts' => true]);
        $this->assertContains('admin.business-accounts.create', $this->menu($admin));
    }

    public function test_the_create_button_is_hidden_when_nothing_can_be_created(): void
    {
        $role = Role::query()->create(['name' => 'Read only', 'slug' => 'read-only', 'description' => 'Test role']);
        $role->permissions()->sync(Permission::query()->whereIn('slug', [AdminPermission::DashboardView->value, AdminPermission::OrdersView->value])->pluck('id'));
        $readOnly = $this->admin('read-only', ['role_id' => $role->id]);

        $this->actingAs($readOnly, 'admin')->get('/admin')->assertOk()->assertDontSee('tb-create', false)->assertDontSee('id="createToggle"', false);
        $this->get(route('admin.quotes.create'))->assertForbidden(); // and the pages themselves agree
    }

    public function test_guests_and_customers_get_no_menu_and_no_create_pages(): void
    {
        $this->get(route('admin.quotes.create'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk()->assertDontSee('tb-create', false);

        $this->actingAs(User::factory()->create(), 'web');
        $this->get(route('admin.promo-codes.create'))->assertRedirect(route('admin.login'));
    }

    // ------------------------------------------------------------------ helpers

    /** @return list<string> create route names in menu order */
    private function menu(\App\Models\Admin $admin): array
    {
        return array_keys($this->links($this->actingAs($admin, 'admin')->get('/admin')));
    }

    /** @return array<string, string> route name => href of each Create menu item */
    private function links(TestResponse $response): array
    {
        $links = [];

        foreach ($this->xpath($response->assertOk())->query('//button[@id="createToggle"]/following-sibling::ul//a[@data-create]') as $a) {
            $links[$a->getAttribute('data-create')] = $a->getAttribute('href');
        }

        return $links;
    }

    private function xpath(TestResponse $response): DOMXPath
    {
        $dom = new DOMDocument;
        @$dom->loadHTML((string) $response->getContent());

        return new DOMXPath($dom);
    }
}
