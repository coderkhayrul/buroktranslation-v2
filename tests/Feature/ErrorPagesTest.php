<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ErrorPage;
use App\Services\Content\ErrorPageService;
use App\Services\Settings\SettingService;
use Database\Seeders\ErrorPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** The 401, 403, 404, 500 and 503 pages: status, content, fallbacks and JSON. */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    /** Roll back on the real test connection, also after breakDatabase(). @var list<string> */
    protected array $connectionsToTransact = ['sqlite'];

    private const SECRET = 'SQLSTATE password=hunter2';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false]);

        Route::middleware('web')->get('/_test/abort/{code}', fn (int $code) => abort($code, self::SECRET));
        Route::middleware('web')->get('/_test/crash', fn () => throw new RuntimeException(self::SECRET));
    }

    /** @return array<string, array{int, string}> */
    public static function codes(): array
    {
        return [
            '401' => [401, 'Please sign in to see this page'],
            '403' => [403, "You don't have access to this page"],
            '404' => [404, "We couldn't find that page"],
            '500' => [500, 'Something went wrong on our side'],
            '503' => [503, "We'll be back shortly"],
        ];
    }

    /** A saved page that differs from the default in every field. */
    private function customise(int $code, array $overrides = []): void
    {
        ErrorPage::query()->updateOrCreate(['code' => $code], [
            'badge' => 'Custom badge', 'title' => "Custom title $code", 'message' => 'Custom <b>message</b>',
            'primary_label' => 'See prices', 'primary_url' => '/pricing',
            'secondary_label' => 'Status page', 'secondary_url' => 'https://status.example.com/',
            'show_support' => true, 'icon' => 'fa-clock', 'is_enabled' => true, ...$overrides,
        ]);
        app(ErrorPageService::class)->flush();
    }

    private function breakDatabase(): void
    {
        config([
            'database.connections.broken' => ['driver' => 'sqlite', 'database' => base_path('no-such-folder/none.sqlite'), 'prefix' => ''], // fails at once
            'database.default' => 'broken',
        ]);
        app()->forgetInstance(SettingService::class);
    }

    #[DataProvider('codes')]
    public function test_each_code_renders_its_branded_page_with_the_right_status(int $code, string $title): void
    {
        $this->assertSame(0, ErrorPage::query()->count()); // nothing seeded: the built-in text is used

        $html = $this->get("/_test/abort/$code")->assertStatus($code)
            ->assertSee($title)
            ->assertSee('<span class="err-code">'.$code.'</span>', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('href="'.url('/').'"', false)
            ->assertDontSee('hunter2');

        // 4xx pages keep the site menu; 500 and 503 stand alone.
        $code < 500 ? $html->assertSee('id="mainNav"', false)->assertDontSee('id="newsletterForm"', false) : $html->assertDontSee('id="mainNav"', false);
        $code < 500 ? $html->assertDontSee('Reference:') : $html->assertSee('Reference:');
    }

    public function test_default_buttons(): void
    {
        $this->get('/_test/abort/401')->assertSee('href="'.url('/login').'" class="btn btn-brand btn-lg">Sign in</a>', false);
        $this->get('/no-such-page')->assertNotFound()->assertSee('href="'.url('/order').'" class="btn btn-outline-white btn-lg">Order now</a>', false);
        $this->get('/_test/abort/500')->assertSee('href="'.url('/contact').'" class="btn btn-outline-white btn-lg">Contact support</a>', false);
    }

    #[DataProvider('codes')]
    public function test_admin_content_replaces_the_default(int $code, string $title): void
    {
        $this->customise($code);

        $this->get("/_test/abort/$code")->assertStatus($code)
            ->assertSee("Custom title $code")->assertSee('Custom badge')->assertDontSee($title)
            ->assertSee('Custom &lt;b&gt;message&lt;/b&gt;', false) // escaped
            ->assertSee('href="'.url('/pricing').'" class="btn btn-brand btn-lg">See prices</a>', false)
            ->assertSee('href="https://status.example.com/"', false)
            ->assertSee('fa-solid fa-clock', false)
            ->assertSee('class="err-support', false);
    }

    public function test_a_page_switched_off_shows_the_default_and_unsafe_links_are_dropped(): void
    {
        $this->customise(404, ['is_enabled' => false]);
        $this->get('/no-such-page')->assertNotFound()->assertSee("We couldn't find that page")->assertDontSee('Custom title');

        $this->customise(404, ['secondary_url' => 'javascript:alert(1)', 'show_support' => false]);
        $this->get('/no-such-page')->assertSee('Custom title 404')->assertDontSee('javascript:alert', false)->assertDontSee('class="err-support', false);
    }

    public function test_an_unhandled_exception_shows_the_500_page_with_the_logged_reference(): void
    {
        $logged = null;
        Log::listen(function ($event) use (&$logged): void {
            $logged = $event->context['incident_reference'] ?? $logged;
        });

        $html = $this->get('/_test/crash')->assertStatus(500)
            ->assertSee('Something went wrong on our side')
            ->assertDontSee('hunter2')->assertDontSee('RuntimeException');

        $this->assertMatchesRegularExpression('/^BT-[0-9A-F]{10}$/', (string) $logged);
        $html->assertSee("<code>$logged</code>", false);
    }

    public function test_json_requests_get_json_with_the_same_status(): void
    {
        foreach (array_keys(self::codes()) as $code) {
            $this->getJson("/_test/abort/$code")->assertStatus($code)->assertHeader('Content-Type', 'application/json')->assertJsonStructure(['message']);
        }

        // jQuery's default headers, and any /api path.
        $this->get('/_test/abort/403', ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => '*/*'])->assertForbidden()->assertJsonStructure(['message']);
        $this->get('/api/nothing')->assertNotFound()->assertJsonStructure(['message']);
        $this->getJson('/_test/crash')->assertStatus(500)->assertExactJson(['message' => 'Server Error']);
    }

    public function test_maintenance_mode_shows_the_503_page(): void
    {
        config(['app.maintenance.driver' => 'cache', 'app.maintenance.store' => 'array']); // not the real storage/framework/down file
        $this->customise(503);
        app()->maintenanceMode()->activate(['except' => [], 'redirect' => null, 'retry' => 120, 'refresh' => null, 'secret' => null, 'status' => 503, 'template' => null]);

        $this->get('/')->assertStatus(503)->assertHeader('Retry-After', '120')
            ->assertSee('Custom title 503')
            ->assertDontSee('Reference:'); // planned, not an incident
        $this->getJson('/')->assertStatus(503)->assertJsonStructure(['message']);

        app()->maintenanceMode()->deactivate();
        $this->get('/')->assertOk();
    }

    public function test_the_503_page_can_be_rendered_ahead_of_time(): void
    {
        $html = view('errors.503', ['retryAfter' => null])->render(); // what "artisan down --render" does

        $this->assertStringContainsString('back shortly', $html);
        $this->assertStringNotContainsString('Reference:', $html); // one shared ID would be meaningless
    }

    #[DataProvider('codes')]
    public function test_pages_render_with_the_database_down_and_nothing_cached(int $code, string $title): void
    {
        $this->breakDatabase();

        $this->get("/_test/abort/$code")->assertStatus($code)->assertSee($title)->assertSee('class="err-standalone"', false);
        $this->assertNull(Cache::store('array')->get(config('error_pages.cache_key'))); // defaults are not kept as admin content
    }

    public function test_admin_content_survives_a_database_outage(): void
    {
        $this->customise(500);
        $this->get('/_test/abort/500')->assertSee('Custom title 500'); // copied while the database is up
        $this->breakDatabase();
        Route::middleware('web')->get('/_test/query', fn () => DB::table('users')->count());

        // The site layout would retry the dead connection for every setting it reads.
        $this->get('/no-such-page')->assertNotFound()->assertSee('class="err-standalone"', false);
        $this->get('/_test/query')->assertStatus(500)->assertSee('Custom title 500')->assertDontSee('SQLSTATE');
    }

    public function test_pages_render_when_the_cache_or_the_table_is_missing(): void
    {
        config(['error_pages.cache_store' => 'no-such-store']);
        $this->get('/no-such-page')->assertNotFound()->assertSee("We couldn't find that page");

        config(['error_pages.cache_store' => 'array']);
        DB::statement('DROP TABLE error_pages');
        $this->get('/no-such-page')->assertNotFound()->assertSee("We couldn't find that page");
        $this->get('/_test/crash')->assertStatus(500)->assertSee('Something went wrong on our side');
    }

    public function test_a_failing_site_layout_falls_back_to_the_standalone_one(): void
    {
        $this->app->bind(SettingService::class, fn () => throw new RuntimeException('Redis is down'));

        $this->get('/no-such-page')->assertNotFound()->assertSee("We couldn't find that page")->assertSee('class="err-standalone"', false);
    }

    public function test_panel_errors_do_not_show_the_customer_menu(): void
    {
        $this->get('/admin/no-such-page')->assertNotFound()->assertSee('class="err-standalone"', false)->assertDontSee('id="mainNav"', false);
        $this->get('/linguist/no-such-page')->assertNotFound()->assertSee('class="err-standalone"', false);
    }

    public function test_support_contacts_follow_the_general_settings(): void
    {
        $this->get('/_test/abort/500')->assertSee(config('settings.defaults.general.support_email'));
        app(SettingService::class)->update('general', ['support_email' => 'new@example.com'], null);

        $this->get('/_test/abort/500')->assertSee('new@example.com');
    }

    public function test_the_seeder_is_repeatable_and_keeps_admin_edits(): void
    {
        $this->seed(ErrorPageSeeder::class);
        $this->customise(404, ['updated_by' => Admin::factory()->create()->id]);
        ErrorPage::query()->where('code', 500)->update(['title' => 'Old built-in text']);

        $this->seed(ErrorPageSeeder::class);

        $this->assertSame([401, 403, 404, 500, 503], ErrorPage::query()->orderBy('code')->pluck('code')->all());
        $this->assertSame('Custom title 404', ErrorPage::query()->where('code', 404)->value('title'));
        $this->assertSame('Something went wrong on our side', ErrorPage::query()->where('code', 500)->value('title'));
    }
}
