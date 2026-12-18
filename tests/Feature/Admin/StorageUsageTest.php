<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\OrderFileKind;
use App\Enums\OrderStatus;
use App\Models\Media;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\QuoteFile;
use App\Models\User;
use App\Services\Account\AccountOrderService;
use App\Services\Admin\AdminProfileService;
use App\Services\Admin\StorageUsageService;
use App\Services\Content\MediaService;
use App\Services\Linguist\LinguistApplicationService;
use App\Services\Orders\OrderFileService;
use App\Services\Orders\QuoteService;
use App\Services\Settings\SettingService;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/** The "File storage" widget at the bottom of the admin sidebar. */
class StorageUsageTest extends AdminTestCase
{
    private const MB = 1024 ** 2;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        config(['filesystems.admin_storage_quota_bytes' => 100 * self::MB]);
    }

    // ------------------------------------------------------------- calculation

    public function test_usage_adds_up_every_file_on_the_private_and_public_disks(): void
    {
        Storage::disk('local')->put('order-files/1/a.pdf', str_repeat('a', 3 * self::MB));
        Storage::disk('public')->put('settings/logo.png', str_repeat('b', (int) (1.5 * self::MB)));
        Storage::disk('public')->put('.gitignore', '*');

        $summary = $this->usage()->summary();

        $this->assertSame((int) (4.5 * self::MB), $summary['used_bytes']);
        $this->assertSame('4.5 MB', $summary['used']);
        $this->assertSame('100 MB', $summary['quota']);
        $this->assertSame(4, $summary['percent']);
        $this->assertSame('normal', $summary['status']);
    }

    #[DataProvider('levels')]
    public function test_percentage_is_clamped_and_sets_the_status(int $quota, int $percent, string $status): void
    {
        Storage::disk('local')->put('a.bin', str_repeat('a', 1000));
        config(['filesystems.admin_storage_quota_bytes' => $quota]);

        $summary = $this->usage()->summary();

        $this->assertSame($percent, $summary['percent']);
        $this->assertSame($status, $summary['status']);
    }

    /** @return array<string, array{int, int, string}> */
    public static function levels(): array
    {
        return [
            'almost empty' => [1_000_000, 0, 'normal'],
            'below warning' => [1340, 74, 'normal'],
            'warning' => [1333, 75, 'warning'],
            'critical' => [1111, 90, 'critical'],
            'nearly full is not shown as 100%' => [1001, 99, 'critical'],
            'full' => [1000, 100, 'critical'],
            'over the limit' => [500, 100, 'critical'],
        ];
    }

    #[DataProvider('noQuota')]
    public function test_without_a_quota_only_the_used_space_is_reported(mixed $quota): void
    {
        Storage::disk('local')->put('a.bin', str_repeat('a', 2048));
        config(['filesystems.admin_storage_quota_bytes' => $quota]);

        $summary = $this->usage()->summary();

        $this->assertSame('2 KB', $summary['used']);
        $this->assertNull($summary['quota']);
        $this->assertNull($summary['percent']);
        $this->assertSame('normal', $summary['status']);
    }

    /** @return array<string, array{mixed}> */
    public static function noQuota(): array
    {
        return ['unset' => [null], 'blank in .env' => [''], 'zero' => ['0'], 'negative' => [-5], 'not a number' => ['500GB']];
    }

    // --------------------------------------------------------------- fallbacks

    public function test_recorded_sizes_are_used_when_the_disk_is_not_scanned(): void
    {
        config(['filesystems.admin_storage_scan_seconds' => 0]);
        Storage::disk('local')->put('not-counted.bin', str_repeat('a', 999));
        $this->recordFiles();

        $this->assertSame(111, $this->usage()->summary()['used_bytes']);
    }

    public function test_remote_disks_are_never_listed(): void
    {
        // The S3 driver isn't even installed here: touching the bucket would throw.
        foreach (['local', 'public'] as $disk) {
            Storage::forgetDisk($disk);
            config(["filesystems.disks.$disk" => ['driver' => 's3', 'bucket' => 'files', 'region' => 'us-east-1']]);
        }
        $this->recordFiles();

        $this->assertSame(111, $this->usage()->summary()['used_bytes']);
    }

    public function test_a_failing_cache_still_gives_the_real_usage(): void
    {
        Storage::disk('local')->put('a.bin', str_repeat('a', 2048));
        $this->breakCache();

        $this->assertSame(2048, $this->usage()->summary()['used_bytes']);
        $this->usage()->flush(); // must not throw either
    }

    public function test_a_failing_disk_database_and_cache_give_an_empty_summary_that_is_not_cached(): void
    {
        config(['filesystems.admin_storage_scan_seconds' => 0]);
        $default = config('database.default');
        config(['database.connections.dead' => ['driver' => 'sqlite', 'database' => storage_path('framework/testing/missing.sqlite')], 'database.default' => 'dead']);

        $summary = $this->usage()->summary();

        config(['database.default' => $default]);
        $this->assertNull($summary['used_bytes']);
        $this->assertNull($summary['used']);
        $this->assertNull($summary['percent']);
        $this->assertSame('normal', $summary['status']);

        $this->recordFiles();
        $this->assertSame(111, $this->usage()->summary()['used_bytes'], 'The failure must not be remembered');
    }

    // ---------------------------------------------------------------- caching

    public function test_usage_is_cached_until_flushed_and_expires_by_itself(): void
    {
        $this->assertSame(0, $this->usage()->summary()['used_bytes']);
        Storage::disk('local')->put('a.bin', 'abc');
        $this->assertSame(0, $this->usage()->summary()['used_bytes']);

        $this->usage()->flush();
        $this->assertSame(3, $this->usage()->summary()['used_bytes']);

        Storage::disk('local')->put('b.bin', 'abc');
        $this->travel(StorageUsageService::CACHE_SECONDS + 1)->seconds();
        $this->assertSame(6, $this->usage()->summary()['used_bytes']);
    }

    public function test_a_flush_inside_a_transaction_waits_for_the_commit(): void
    {
        $this->usage()->summary();

        DB::transaction(function (): void {
            Storage::disk('local')->put('a.bin', 'abc');
            $this->usage()->flush();
            $this->assertSame(0, $this->usage()->summary()['used_bytes']);
        });

        $this->assertSame(3, $this->usage()->summary()['used_bytes']);
    }

    public function test_media_uploads_and_deletions_refresh_the_usage(): void
    {
        $admin = $this->admin();

        [$media] = $this->assertRefreshes(fn (): array => app(MediaService::class)->upload([$this->file()], null, $admin));
        $this->assertRefreshes(fn () => app(MediaService::class)->delete($media, $admin));
    }

    public function test_order_file_uploads_and_deletions_refresh_the_usage(): void
    {
        $order = Order::factory()->create();
        $files = app(OrderFileService::class);

        $file = $this->assertRefreshes(fn (): OrderFile => $files->store($order, $this->file(), OrderFileKind::Source, null));
        $this->assertRefreshes(fn (): OrderFile => $files->adopt(Order::factory()->create(), $file->path, 'a.pdf', 'application/pdf', 64));
        $this->assertRefreshes(fn () => $files->delete($file));
    }

    public function test_customers_deleting_their_files_refreshes_the_usage(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->forUser($user)->create();
        $order->forceFill(['status' => OrderStatus::Delivered])->save();
        app(OrderFileService::class)->store($order, $this->file(), OrderFileKind::Source, null);

        $this->assertRefreshes(fn (): int => app(AccountOrderService::class)->deleteFiles($order, $user));
    }

    public function test_quote_file_uploads_and_deletions_refresh_the_usage(): void
    {
        $quotes = app(QuoteService::class);
        $data = [
            'customer_name' => 'Ana', 'customer_email' => 'ana@example.com', 'service_type' => 'standard', 'quantity' => 900,
            'turnaround_hours' => 24, 'valid_until' => now()->addWeek(), 'lines' => [['label' => 'Total', 'amount' => '90']],
        ];

        $quote = $this->assertRefreshes(fn () => $quotes->create($data, [$this->file()], $this->admin()));
        $this->assertRefreshes(fn () => $quotes->removeFile($quote->files()->sole()));
    }

    public function test_settings_images_avatars_and_cvs_refresh_the_usage(): void
    {
        $admin = $this->admin();
        $settings = app(SettingService::class);
        $this->assertRefreshes(fn () => $settings->update('general', ['logo' => $this->file()], $admin));
        $this->assertRefreshes(fn () => $settings->update('general', [], $admin, [], ['logo']));

        $profile = ['name' => $admin->name, 'email' => $admin->email];
        $this->assertRefreshes(fn () => app(AdminProfileService::class)->updateProfile($admin, $profile, $this->file()));
        $this->assertRefreshes(fn () => app(AdminProfileService::class)->updateProfile($admin, $profile, null, true));

        $this->assertRefreshes(fn () => app(LinguistApplicationService::class)->submit([
            'full_name' => 'Ana Ruiz', 'email' => 'ana@example.com', 'country' => 'Spain', 'experience' => '3_5',
            'weekly_hours' => 20, 'language_pairs' => [], 'specializations' => [],
        ], $this->file(), null));
    }

    // ----------------------------------------------------------------- sidebar

    public function test_the_sidebar_shows_the_real_usage_to_every_admin_role(): void
    {
        Storage::disk('local')->put('a.bin', str_repeat('a', 68 * self::MB));

        foreach (['super-admin', 'support-reviewer'] as $role) {
            $foot = $this->foot($role);
            $this->assertSame('68%', $this->text($foot, '//strong'));
            $this->assertSame('68 MB of 100 MB used', $this->text($foot, '//small'));
            $meter = $this->meter($foot);
            $this->assertSame('68', $meter->getAttribute('aria-valuenow'));
            $this->assertSame('width:68%', $meter->getElementsByTagName('span')->item(0)->getAttribute('style'));
            $this->assertSame('', $meter->getElementsByTagName('span')->item(0)->getAttribute('class'));
        }
    }

    public function test_the_meter_changes_colour_when_storage_runs_low(): void
    {
        Storage::disk('local')->put('a.bin', str_repeat('a', 1000));

        foreach ([1250 => 'bg-warning', 1050 => 'bg-danger'] as $quota => $class) {
            config(['filesystems.admin_storage_quota_bytes' => $quota]);
            $this->assertSame($class, $this->meter($this->foot())->getElementsByTagName('span')->item(0)->getAttribute('class'));
        }
    }

    public function test_the_sidebar_shows_used_space_only_when_there_is_no_quota(): void
    {
        Storage::disk('local')->put('a.bin', str_repeat('a', 2048));
        config(['filesystems.admin_storage_quota_bytes' => 0]);

        $foot = $this->foot();
        $this->assertSame('2 KB', $this->text($foot, '//strong'));
        $this->assertSame('No storage limit set', $this->text($foot, '//small'));
        $this->assertNull($this->meter($foot));
    }

    public function test_the_sidebar_survives_when_usage_cannot_be_read(): void
    {
        config(['filesystems.admin_storage_scan_seconds' => 0]);
        Schema::drop('quote_files');

        $foot = $this->foot();
        $this->assertSame('Usage unavailable', $this->text($foot, '//small'));
        $this->assertNull($this->meter($foot));
    }

    public function test_public_pages_never_calculate_usage(): void
    {
        $this->mock(StorageUsageService::class)->shouldNotReceive('summary');

        $this->get('/')->assertOk()->assertDontSee('sb-storage');
        $this->get('/admin/login')->assertOk()->assertDontSee('sb-storage');
        $this->assertStringContainsString('Usage unavailable', view('partials.admin.sidebar')->render()); // no signed-in admin
    }

    // ----------------------------------------------------------------- helpers

    private function usage(): StorageUsageService
    {
        return app(StorageUsageService::class);
    }

    private function file(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('file.txt', str_repeat('x', 64));
    }

    /**
     * Runs $change with a cached figure in place and checks that the next read matches the disks.
     *
     * @template T
     *
     * @param  callable(): T  $change
     * @return T
     */
    private function assertRefreshes(callable $change): mixed
    {
        $this->usage()->flush();
        $before = $this->usage()->summary()['used_bytes'];
        $result = $change();
        $after = $this->usage()->summary()['used_bytes'];

        $actual = 0;
        foreach (['local', 'public'] as $disk) {
            foreach (Storage::disk($disk)->allFiles() as $path) {
                $actual += Storage::disk($disk)->size($path);
            }
        }
        $this->assertNotSame($before, $actual, 'The change must add or remove a file');
        $this->assertSame($actual, $after, 'The sidebar would show an old figure');

        return $result;
    }

    /** 111 recorded bytes: media 1, order file 10, quote file 100. */
    private function recordFiles(): void
    {
        (new Media)->forceFill(['disk' => 'public', 'path' => 'media/a.png', 'original_name' => 'a.png', 'mime_type' => 'image/png', 'extension' => 'png', 'size' => 1])->save();
        (new OrderFile)->forceFill(['order_id' => Order::factory()->create()->id, 'kind' => OrderFileKind::Source, 'path' => 'a', 'name' => 'a', 'mime' => 'a', 'size' => 10])->save();
        $quote = app(QuoteService::class)->create([
            'customer_name' => 'Ana', 'customer_email' => 'ana@example.com', 'service_type' => 'standard', 'quantity' => 1,
            'turnaround_hours' => 24, 'valid_until' => now()->addWeek(), 'lines' => [['label' => 'Total', 'amount' => '90']],
        ], [], $this->admin());
        (new QuoteFile)->forceFill(['quote_id' => $quote->id, 'path' => 'a', 'name' => 'a', 'mime' => 'a', 'size' => 100])->save();
    }

    private function breakCache(): void
    {
        app('cache')->extend('broken', fn () => throw new RuntimeException('Cache is down'));
        config(['cache.stores.broken' => ['driver' => 'broken'], 'cache.default' => 'broken']);
    }

    private function foot(string $role = 'super-admin'): DOMXPath
    {
        $response = $this->actingAs($this->admin($role), 'admin')->get(route('admin.profile.show'))->assertOk();
        $page = new DOMDocument;
        @$page->loadHTML((string) $response->getContent());
        $foot = (new DOMXPath($page))->query('//div[@class="sidebar-foot"]/div[@class="sb-storage"]')->item(0);
        $this->assertNotNull($foot, 'The storage widget is missing from .sidebar-foot');

        $dom = new DOMDocument;
        $dom->appendChild($dom->importNode($foot, true));

        return new DOMXPath($dom);
    }

    private function text(DOMXPath $foot, string $query): string
    {
        return trim((string) $foot->query($query)->item(0)?->textContent);
    }

    private function meter(DOMXPath $foot): ?DOMElement
    {
        return $foot->query('//div[@role="progressbar"]')->item(0);
    }
}
