<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Enums\AdminPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\UpdateRobotsRequest;
use App\Services\Seo\SitemapService;
use App\Services\Settings\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Content -> SEO: robots.txt directives and a look at the generated sitemap. */
class SeoController extends Controller
{
    public function __construct(private readonly SettingService $settings, private readonly SitemapService $sitemap) {}

    public function edit(Request $request): View
    {
        Gate::forUser($request->user('admin'))->authorize(AdminPermission::ContentManage->value);

        return view('admin.seo.edit', [
            'robotsTxt' => $this->settings->get('seo.robots_txt'),
            'preview' => $this->sitemap->robotsTxt(),
            'entries' => $this->sitemap->entries(),
        ]);
    }

    public function update(UpdateRobotsRequest $request): RedirectResponse
    {
        $changed = $this->settings->update('seo', ['robots_txt' => $request->robotsTxt()], $request->user('admin'));

        return to_route('admin.seo.edit')->with('status', $changed ? 'robots.txt saved.' : 'No changes to save.');
    }
}
