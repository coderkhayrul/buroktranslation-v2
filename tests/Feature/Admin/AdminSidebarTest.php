<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Testing\TestResponse;

/** The sidebar marks the current link active and opens only the dropdown that holds it. */
class AdminSidebarTest extends AdminTestCase
{
    private const DROPDOWNS = ['sbOrders', 'sbLinguists', 'sbSettings'];

    public function test_top_level_links_are_active_on_their_routes_only(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $nav = $this->nav($this->get('/admin'));
        $this->assertActiveLink($nav, route('admin.dashboard'));
        $this->assertNotActiveLink($nav, route('admin.analytics.index'));
        $this->assertOnlyOpen($nav, null);

        $nav = $this->nav($this->get(route('admin.analytics.index', ['range' => '7d'])));
        $this->assertActiveLink($nav, route('admin.analytics.index'));
        $this->assertNotActiveLink($nav, route('admin.dashboard'));
        $this->assertOnlyOpen($nav, null);

        $nav = $this->nav($this->get(route('admin.quotes.index')));
        $this->assertActiveLink($nav, route('admin.quotes.index'));
        $this->assertOnlyOpen($nav, null); // Quotes sits next to the Orders dropdown, not in it

        $nav = $this->nav($this->get(route('admin.activity-logs.index')));
        $this->assertActiveLink($nav, route('admin.activity-logs.index'));
        $this->assertSame(1, $nav->query('//nav[@id="sidebarNav"]//a[@aria-current="page"]')->length);
    }

    public function test_the_orders_dropdown_opens_with_the_current_tab_active(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $nav = $this->nav($this->get(route('admin.orders.index', ['tab' => 'unassigned'])));
        $this->assertOnlyOpen($nav, 'sbOrders');
        $this->assertActiveLink($nav, route('admin.orders.index', ['tab' => 'unassigned']));
        $this->assertNotActiveLink($nav, route('admin.orders.index'));

        $nav = $this->nav($this->get(route('admin.orders.index')));
        $this->assertOnlyOpen($nav, 'sbOrders');
        $this->assertActiveLink($nav, route('admin.orders.index'));
    }

    public function test_the_linguists_and_settings_dropdowns_open_on_their_child_routes(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $nav = $this->nav($this->get(route('admin.linguist-applications.index')));
        $this->assertOnlyOpen($nav, 'sbLinguists');
        $this->assertActiveLink($nav, route('admin.linguist-applications.index'));
        $this->assertNotActiveLink($nav, route('admin.linguists.index'));

        $nav = $this->nav($this->get(route('admin.assignments.index')));
        $this->assertOnlyOpen($nav, 'sbLinguists');
        $this->assertActiveLink($nav, route('admin.assignments.index'));

        $nav = $this->nav($this->get(route('admin.settings.pricing.edit')));
        $this->assertOnlyOpen($nav, 'sbSettings');
        $this->assertActiveLink($nav, route('admin.settings.pricing.edit'));
        $this->assertNotActiveLink($nav, route('admin.settings.general.edit'));

        $nav = $this->nav($this->get(route('admin.settings.email-templates.index')));
        $this->assertOnlyOpen($nav, 'sbSettings');
        $this->assertActiveLink($nav, route('admin.settings.email-templates.index'));
    }

    public function test_guests_and_customers_never_see_the_admin_sidebar(): void
    {
        $this->get(route('admin.analytics.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk()->assertDontSee('id="sidebarNav"', false);
    }

    // ------------------------------------------------------------------ helpers

    private function nav(TestResponse $response): DOMXPath
    {
        $response->assertOk();
        $dom = new DOMDocument;
        @$dom->loadHTML((string) $response->getContent());

        return new DOMXPath($dom);
    }

    private function link(DOMXPath $nav, string $href): DOMElement
    {
        $found = $nav->query('//nav[@id="sidebarNav"]//a[@href="'.$href.'"]');
        $this->assertSame(1, $found->length, "Sidebar link $href not found once");

        return $found->item(0);
    }

    private function assertActiveLink(DOMXPath $nav, string $href): void
    {
        $a = $this->link($nav, $href);
        $this->assertTrue($this->hasClass($a, 'active'), "$href should be active");
        $this->assertSame('page', $a->getAttribute('aria-current'));
        $this->assertTrue($this->hasClass($a->parentNode, 'active'), "The <li> of $href should be active");
    }

    private function assertNotActiveLink(DOMXPath $nav, string $href): void
    {
        $a = $this->link($nav, $href);
        $this->assertFalse($this->hasClass($a, 'active'), "$href should not be active");
        $this->assertFalse($a->hasAttribute('aria-current'));
        $this->assertFalse($this->hasClass($a->parentNode, 'active'));
    }

    /** Exactly one dropdown (or none) is expanded; the others are collapsed. */
    private function assertOnlyOpen(DOMXPath $nav, ?string $open): void
    {
        foreach (self::DROPDOWNS as $id) {
            $ul = $nav->query('//ul[@id="'.$id.'"]')->item(0);
            $toggle = $nav->query('//a[@aria-controls="'.$id.'"]')->item(0);
            $this->assertNotNull($ul, "#$id missing");
            $isOpen = $id === $open;

            $this->assertSame($isOpen, $this->hasClass($ul, 'show'), "#$id show");
            $this->assertSame($isOpen ? 'true' : 'false', $toggle->getAttribute('aria-expanded'), "#$id aria-expanded");
            $this->assertSame(! $isOpen, $this->hasClass($toggle, 'collapsed'), "#$id toggle collapsed");
            $this->assertSame($isOpen, $this->hasClass($toggle, 'active'), "#$id toggle active");
            $this->assertSame($isOpen, $this->hasClass($ul->parentNode, 'active') && $this->hasClass($ul->parentNode, 'open'), "#$id parent li active open");
        }
    }

    private function hasClass(mixed $node, string $class): bool
    {
        return $node instanceof DOMElement && in_array($class, preg_split('/\s+/', trim($node->getAttribute('class'))) ?: [], true);
    }
}
