<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\ActivityCategory;
use App\Models\Admin;
use App\Models\ErrorPage;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Settings\SettingService;
use App\Support\IncidentReference;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Content of the 401, 403, 404, 500 and 503 pages: admin edits over the built-in text in config/error_pages.php.
 *
 * Visitor-facing reads must never throw, because they run while another error is being rendered.
 */
class ErrorPageService
{
    /** A site path (/order) or a full https:// link; never javascript: or //host. */
    public const LINK_PATTERN = '/^(\/(?![\/\\\\])[^\s]*|https:\/\/[^\s]+)$/D';

    public function __construct(
        private readonly ActivityLogService $activity,
        private readonly SettingService $settings,
    ) {}

    /** @return list<int> */
    public static function codes(): array
    {
        return array_keys(config('error_pages.pages'));
    }

    /** @return array<string, mixed> the built-in content of one page */
    public static function defaults(int $code): array
    {
        return config("error_pages.pages.$code");
    }

    /** @return Collection<int, ErrorPage> every page for the admin list; pages never saved come with the built-in content */
    public function all(): Collection
    {
        $saved = ErrorPage::query()->with('editor:id,name')->get()->keyBy('code');

        return collect(self::codes())->map(fn (int $code): ErrorPage => $saved->get($code) ?? $this->unsaved($code));
    }

    public function find(int $code): ErrorPage
    {
        return ErrorPage::query()->with('editor:id,name')->where('code', $code)->first() ?? $this->unsaved($code);
    }

    /** @param array<string, mixed> $data */
    public function update(ErrorPage $page, array $data, Admin $by): ErrorPage
    {
        $page->fill([...$data, 'updated_by' => $by->getKey()]);
        $changed = array_values(array_diff(array_keys($page->getDirty()), ['updated_by', 'code']));
        $page->save();

        $this->flush();
        $this->content(); // copy the new text now, while the database is up

        $this->activity->log(ActivityCategory::Admin, 'error_page.updated', sprintf('Edited the %d error page', $page->code), $page, ['changed' => $changed], $by);

        return $page;
    }

    /** Drop the copy used by the error pages (after a write here, in the seeder or to the General settings). */
    public function flush(): void
    {
        try {
            Cache::store(config('error_pages.cache_store'))->forget(config('error_pages.cache_key'));
        } catch (Throwable $e) {
            Log::warning('The error page cache could not be cleared.', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Everything an error view needs.
     *
     * @return array<string, mixed>
     */
    public function forVisitor(int $code, ?Throwable $exception, Request $request): array
    {
        $content = $this->content();

        return [
            ...self::present($code, $content['pages'][$code] ?? self::defaults($code), $content['site']),
            'layout' => $code < 500 && $content['loaded'] ? $this->layout($request) : 'errors.layout',
            'reference' => $code >= 500 && $exception !== null ? $this->reference($code, $request) : null,
        ];
    }

    /**
     * The built-in page, using nothing but config.
     *
     * @return array<string, mixed>
     */
    public static function fallback(int $code): array
    {
        return [
            ...self::present($code, self::defaults($code), self::defaultSite()),
            'layout' => 'errors.layout',
            'reference' => null,
        ];
    }

    /**
     * Admin content and contact details, cached in a store that doesn't need the database.
     * "loaded" is false when neither the cache nor the database could be read.
     *
     * @return array{loaded: bool, pages: array<int, array<string, mixed>>, site: array<string, ?string>}
     */
    private function content(): array
    {
        try {
            return ['loaded' => true, ...Cache::store(config('error_pages.cache_store'))
                ->rememberForever(config('error_pages.cache_key'), fn (): array => $this->load())];
        } catch (Throwable) {
            // No cached copy and no database (or the table isn't migrated yet): built-in text, nothing cached.
            return ['loaded' => false, 'pages' => [], 'site' => self::defaultSite()];
        }
    }

    /** @return array{pages: array<int, array<string, mixed>>, site: array<string, ?string>} */
    private function load(): array
    {
        // Read the pages first: this throws when the database is down, so defaults are never cached as real values.
        $pages = ErrorPage::query()->where('is_enabled', true)->whereIn('code', self::codes())->get()
            ->mapWithKeys(fn (ErrorPage $page): array => [$page->code => $page->only(array_keys(self::defaults($page->code)))])
            ->all();

        $general = $this->settings->group('general');

        return ['pages' => $pages, 'site' => [
            'name' => $general['site_name'],
            'phone' => $general['support_phone'],
            'email' => $general['support_email'],
            'logo_url' => $this->settings->imageUrl('general.logo'),
        ]];
    }

    /** @return array<string, ?string> */
    private static function defaultSite(): array
    {
        return [
            'name' => config('settings.defaults.general.site_name'),
            'phone' => config('settings.defaults.general.support_phone'),
            'email' => config('settings.defaults.general.support_email'),
            'logo_url' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $page
     * @param  array<string, ?string>  $site
     * @return array<string, mixed>
     */
    private static function present(int $code, array $page, array $site): array
    {
        return [
            'code' => $code,
            'badge' => $page['badge'],
            'title' => $page['title'],
            'message' => $page['message'],
            'icon' => $page['icon'] ?? self::defaults($code)['icon'],
            'primary' => self::button($page['primary_label'], $page['primary_url']),
            'secondary' => self::button($page['secondary_label'], $page['secondary_url']),
            'support' => $page['show_support'] ? array_filter(['phone' => $site['phone'], 'email' => $site['email']]) : [],
            'site_name' => $site['name'],
            'logo_url' => $site['logo_url'],
        ];
    }

    /** @return array{label: string, href: string}|null */
    private static function button(?string $label, ?string $url): ?array
    {
        if (blank($label) || blank($url) || ! preg_match(self::LINK_PATTERN, $url)) {
            return null;
        }

        return ['label' => $label, 'href' => str_starts_with($url, '/') ? url($url) : $url];
    }

    /**
     * The full site layout (menu, footer) when it can be rendered, else the standalone one. Only for 401, 403 and 404.
     * The admin and linguist panels use the standalone layout: the customer menu doesn't belong there.
     */
    private function layout(Request $request): string
    {
        if ($request->is('admin', 'admin/*', 'linguist', 'linguist/*')) {
            return 'errors.layout';
        }

        try {
            // One connection attempt. The site layout would retry a dead database on every settings read, for minutes.
            DB::connection()->getPdo();

            // What the site header and footer read: settings and the signed-in customer.
            $this->settings->group('general');
            Auth::guard('web')->check();

            return 'layouts.frontend';
        } catch (Throwable) {
            return 'errors.layout';
        }
    }

    /** The ID shown to the visitor, always findable in the log. None for planned maintenance, which isn't an incident. */
    private function reference(int $code, Request $request): ?string
    {
        if (app()->isDownForMaintenance()) {
            return null;
        }

        $logged = IncidentReference::exists($request);
        $reference = IncidentReference::for($request);

        if (! $logged) { // abort(500) and abort(503) are not reported by Laravel
            Log::warning("A $code error page was shown.", ['incident_reference' => $reference, 'path' => $request->path()]);
        }

        return $reference;
    }

    private function unsaved(int $code): ErrorPage
    {
        return new ErrorPage(['code' => $code, 'is_enabled' => true, ...self::defaults($code)]);
    }
}
