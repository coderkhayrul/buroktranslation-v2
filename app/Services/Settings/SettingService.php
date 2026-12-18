<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Enums\ActivityCategory;
use App\Models\Admin;
use App\Models\Setting;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Admin\StorageUsageService;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Reads and writes System -> Settings.
 *
 * Stored rows are cached forever (one cache entry for every group) and the cache
 * is dropped on every write. Credentials stay encrypted inside the cache too and
 * are decrypted only when read.
 */
class SettingService
{
    public const IMAGE_DISK = 'public';

    /** @var array<string, array<string, array{v: mixed, e: ?string}>>|null */
    private ?array $rows = null;

    public function __construct(
        private readonly Cache $cache,
        private readonly ActivityLogService $activity,
        private readonly StorageUsageService $storageUsage,
    ) {}

    /** @return list<string> */
    public function groups(): array
    {
        return array_keys(config('settings.defaults'));
    }

    /** One value by "group.key", e.g. get('pricing.certified_page_rate'). */
    public function get(string $path, mixed $default = null): mixed
    {
        [$group, $key] = $this->split($path);

        return $this->group($group)[$key] ?? $default;
    }

    /**
     * Every value of a group: saved values over defaults, credentials decrypted.
     *
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        $defaults = $this->defaults($group);
        $stored = $this->rows()[$group] ?? [];
        $values = $defaults;

        foreach ($stored as $key => $row) {
            if (! array_key_exists($key, $defaults)) {
                continue; // a key that was removed from config
            }

            $values[$key] = $this->isSecret($group, $key) ? $this->decrypt($row['e']) : $row['v'];
        }

        return $values;
    }

    /**
     * A group for a form: credentials are replaced with whether one is saved.
     *
     * @return array{values: array<string, mixed>, saved_secrets: array<string, bool>}
     */
    public function formData(string $group): array
    {
        $values = $this->group($group);
        $saved = [];

        foreach ($this->secrets($group) as $key) {
            $saved[$key] = filled($values[$key] ?? null);
            $values[$key] = null;
        }

        return ['values' => $values, 'saved_secrets' => $saved];
    }

    /**
     * Save values for one group.
     *
     * Credentials: a blank value keeps the saved one; keys in $clearSecrets are removed.
     * Images: pass UploadedFile to replace, keys in $removeImages to delete.
     *
     * @param  array<string, mixed>  $values
     * @param  list<string>  $clearSecrets
     * @param  list<string>  $removeImages
     * @return list<string> keys that changed
     */
    public function update(string $group, array $values, ?Admin $by, array $clearSecrets = [], array $removeImages = []): array
    {
        $defaults = $this->defaults($group);
        $current = $this->group($group);
        $changed = [];
        $oldFiles = [];
        $newFiles = [];

        try {
            DB::transaction(function () use ($group, $values, $by, $clearSecrets, $removeImages, $defaults, $current, &$changed, &$oldFiles, &$newFiles): void {
                foreach ($defaults as $key => $default) {
                    $isSecret = $this->isSecret($group, $key);
                    $isImage = $this->isImage($group, $key);

                    if ($isSecret && in_array($key, $clearSecrets, true)) {
                        $value = null;
                    } elseif ($isImage && ($values[$key] ?? null) instanceof UploadedFile) {
                        $value = $values[$key]->store('settings', self::IMAGE_DISK);
                        $newFiles[] = $value;
                    } elseif ($isImage && in_array($key, $removeImages, true)) {
                        $value = null;
                    } elseif (! array_key_exists($key, $values) || ($isSecret && blank($values[$key])) || $isImage) {
                        continue; // not submitted, blank credential, or image left as is
                    } else {
                        $value = $values[$key];
                    }

                    if ($value === ($current[$key] ?? null)) {
                        continue;
                    }

                    if ($isImage && filled($current[$key] ?? null)) {
                        $oldFiles[] = $current[$key];
                    }

                    Setting::query()->updateOrCreate(
                        ['group' => $group, 'key' => $key],
                        [
                            'value' => $isSecret ? null : $value,
                            'encrypted_value' => $isSecret && filled($value) ? (string) $value : null,
                            'updated_by' => $by?->getKey(),
                        ],
                    );

                    $changed[] = $key;
                }
            });
        } catch (\Throwable $e) {
            Storage::disk(self::IMAGE_DISK)->delete($newFiles);

            throw $e;
        }

        if ($changed === []) {
            return [];
        }

        $this->flush();
        Storage::disk(self::IMAGE_DISK)->delete($oldFiles);

        if ($newFiles !== [] || $oldFiles !== []) {
            $this->storageUsage->flush();
        }

        // Queue workers keep config in memory: ask them to restart after their current job.
        Artisan::call('queue:restart');

        // Only key names are logged: values may be credentials or personal data.
        $this->activity->log(
            ActivityCategory::Admin,
            'settings.updated',
            sprintf('Updated %s settings', $group),
            null,
            ['group' => $group, 'changed' => $changed],
            $by,
        );

        return $changed;
    }

    /** Public URL of an uploaded settings image, or the fallback. */
    public function imageUrl(string $path, ?string $fallback = null): ?string
    {
        $file = $this->get($path);

        return filled($file) ? Storage::disk(self::IMAGE_DISK)->url($file) : $fallback;
    }

    /** Drop the cache (after a write, or from tinker). */
    public function flush(): void
    {
        $this->rows = null;
        $this->cache->forget($this->cacheKey());
    }

    /** @return list<string> */
    public function secrets(string $group): array
    {
        return config("settings.secrets.$group", []);
    }

    public function isSecret(string $group, string $key): bool
    {
        return in_array($key, $this->secrets($group), true);
    }

    public function isImage(string $group, string $key): bool
    {
        return in_array($key, config("settings.images.$group", []), true);
    }

    /** @return array<string, mixed> */
    public function defaults(string $group): array
    {
        $defaults = config("settings.defaults.$group");

        if (! is_array($defaults)) {
            throw new InvalidArgumentException("Unknown settings group [$group].");
        }

        return $defaults;
    }

    /** @return array<string, array<string, array{v: mixed, e: ?string}>> */
    private function rows(): array
    {
        if ($this->rows !== null) {
            return $this->rows;
        }

        try {
            return $this->rows = $this->cache->rememberForever($this->cacheKey(), function (): array {
                $rows = [];

                foreach (Setting::query()->get(['group', 'key', 'value', 'encrypted_value']) as $setting) {
                    $rows[$setting->group][$setting->key] = [
                        'v' => $setting->value,
                        // still encrypted: decrypted per read in decrypt()
                        'e' => $setting->getRawOriginal('encrypted_value'),
                    ];
                }

                return $rows;
            });
        } catch (QueryException) {
            // Table not migrated yet (fresh install, artisan commands): use defaults, don't cache.
            return [];
        }
    }

    private function decrypt(?string $payload): ?string
    {
        if ($payload === null || $payload === '') {
            return null;
        }

        try {
            return Crypt::decryptString($payload);
        } catch (DecryptException) {
            // APP_KEY changed since it was saved: treat as not set, so it can be re-entered.
            Log::warning('A saved setting credential could not be decrypted; re-enter it in System -> Settings.');

            return null;
        }
    }

    /** @return array{0: string, 1: string} */
    private function split(string $path): array
    {
        $parts = explode('.', $path, 2);

        if (count($parts) !== 2) {
            throw new InvalidArgumentException("Setting path must be \"group.key\", got [$path].");
        }

        return [$parts[0], $parts[1]];
    }

    private function cacheKey(): string
    {
        return (string) config('settings.cache_key');
    }
}
