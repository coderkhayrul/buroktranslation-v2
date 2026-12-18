<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\UpdateErrorPageRequest;
use App\Models\ErrorPage;
use App\Services\Content\ErrorPageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Settings -> Error pages: what visitors see on a 401, 403, 404, 500 or 503. */
class ErrorPageController extends Controller
{
    public function __construct(private readonly ErrorPageService $errorPages) {}

    public function index(Request $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', ErrorPage::class);

        return view('admin.settings.error-pages.index', ['pages' => $this->errorPages->all()]);
    }

    public function edit(Request $request, int $code): View
    {
        $page = $this->errorPages->find($code);
        Gate::forUser($request->user('admin'))->authorize('update', $page);

        return view('admin.settings.error-pages.edit', [
            'page' => $page,
            'defaults' => ErrorPageService::defaults($code),
            'icons' => config('error_pages.icons'),
        ]);
    }

    public function update(UpdateErrorPageRequest $request, int $code): RedirectResponse
    {
        $this->errorPages->update($request->errorPage(), $request->pageData(), $request->user('admin'));

        return to_route('admin.settings.error-pages.edit', $code)->with('status', "Error page $code saved.");
    }
}
