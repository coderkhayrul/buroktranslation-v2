<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Media;
use App\Models\OrderFile;
use App\Models\QuoteFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Throwable;

/**
 * Space used by uploaded files, for the "File storage" widget in the admin sidebar.
 *
 * Nothing here may throw: the sidebar is on every admin page, and flush() runs after uploads that already succeeded.
 */
class StorageUsageService
{
    public const CACHE_KEY = 'admin.storage_usage.v1';

    public const CACHE_SECONDS = 600;

    /** Every disk the app writes uploads to. */
    private const DISKS = ['local', 'public'];

    private const WARNING_PERCENT = 75;

    private const CRITICAL_PERCENT = 90;

    /**
     * Sizes are null when usage can't be read; quota and percent are null when there is no limit.
     *
     * @return array{used_bytes: ?int, used: ?string, quota: ?string, percent: ?int, status: 'normal'|'warning'|'critical'}
     */
    public function summary(): array
    {
        $used = $this->usedBytes();
        $quota = $this->quotaBytes();
        // Rounded down, so 100% is only shown when the limit is reached.
        $percent = $used !== null && $quota !== null ? (int) min(100, floor($used / $quota * 100)) : null;

        return [
            'used_bytes' => $used,
            'used' => $used !== null ? self::format($used) : null,
            'quota' => $quota !== null ? self::format($quota) : null,
            'percent' => $percent,
            'status' => match (true) {
                $percent >= self::CRITICAL_PERCENT => 'critical',
                $percent >= self::WARNING_PERCENT => 'warning',
                default => 'normal',
            },
        ];
    }

    /** Call after files are stored or deleted. Inside a transaction it waits for the commit. */
    public function flush(): void
    {
        try {
            DB::afterCommit(function (): void {
                try {
                    Cache::forget(self::CACHE_KEY);
                } catch (Throwable $e) {
                    Log::warning('The storage usage cache could not be cleared.', ['error' => $e->getMessage()]);
                }
            });
        } catch (Throwable $e) {
            Log::warning('The storage usage cache could not be cleared.', ['error' => $e->getMessage()]);
        }
    }

    /** The configured limit; null (no limit) when it is unset, zero or not a number. */
    private function quotaBytes(): ?int
    {
        $quota = config('filesystems.admin_storage_quota_bytes');

        return is_numeric($quota) && (int) $quota > 0 ? (int) $quota : null;
    }

    private function usedBytes(): ?int
    {
        try {
            $cached = Cache::get(self::CACHE_KEY);
        } catch (Throwable) {
            $cached = null; // cache down: calculate it for this page
        }

        if (is_numeric($cached)) {
            return (int) $cached;
        }

        try {
            $used = array_sum(array_map($this->diskBytes(...), self::DISKS));
        } catch (Throwable $e) {
            Log::warning('Storage usage could not be calculated.', ['error' => $e->getMessage()]);

            return null;
        }

        try {
            Cache::put(self::CACHE_KEY, $used, self::CACHE_SECONDS);
        } catch (Throwable) {
            // Cache down: the figure is still right for this page.
        }

        return $used;
    }

    private function diskBytes(string $disk): int
    {
        $seconds = (float) config('filesystems.admin_storage_scan_seconds');

        // A remote bucket is never listed: that is slow and billed per request.
        if ($seconds <= 0 || config("filesystems.disks.$disk.driver") !== 'local') {
            return $this->recordedBytes($disk);
        }

        try {
            return $this->scan($disk, microtime(true) + $seconds);
        } catch (Throwable $e) {
            Log::notice('A storage disk could not be measured; using the sizes recorded in the database.', ['disk' => $disk, 'error' => $e->getMessage()]);

            return $this->recordedBytes($disk);
        }
    }

    /** Real size of every file on a local disk. Throws when the folder can't be read or the time runs out. */
    private function scan(string $disk, float $deadline): int
    {
        $root = Storage::disk($disk)->path('');

        if (! is_dir($root)) {
            return 0; // created with the first upload
        }

        $bytes = 0;

        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('The scan took too long.');
            }

            if ($file->isLink() || $file->getFilename() === '.gitignore') {
                continue;
            }

            try {
                $bytes += (int) $file->getSize();
            } catch (RuntimeException) {
                // Deleted since the folder was listed (e.g. a temporary file).
            }
        }

        return $bytes;
    }

    /** Sizes saved with the uploads. Avatars, settings images and CVs have no recorded size, so this is slightly low. */
    private function recordedBytes(string $disk): int
    {
        $bytes = (int) Media::query()->where('disk', $disk)->sum('size');

        return $disk === 'local'
            ? $bytes + (int) OrderFile::query()->sum('size') + (int) QuoteFile::query()->sum('size')
            : $bytes;
    }

    private static function format(int $bytes): string
    {
        return Number::fileSize($bytes, maxPrecision: 1);
    }
}
