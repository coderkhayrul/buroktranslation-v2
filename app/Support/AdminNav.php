<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Sidebar state for the current request: which links are active and which dropdowns are open.
 * A link is active on its own route and on its child routes (admin.quotes.* covers index, show, edit).
 * A dropdown is open (and its parent item active) when any of its children is active.
 */
final class AdminNav
{
    public function __construct(private readonly Request $request) {}

    /** True when the current route matches any of the route-name patterns. */
    public function active(string ...$patterns): bool
    {
        return $patterns !== [] && $this->request->routeIs(...$patterns);
    }

    /** Orders dropdown: the tab of the orders list being viewed ('all' without ?tab), else null. */
    public function ordersTab(): ?string
    {
        if (! $this->active('admin.orders.index')) {
            return null;
        }

        $tab = $this->request->query('tab');

        return is_string($tab) && $tab !== '' ? $tab : 'all';
    }
}
