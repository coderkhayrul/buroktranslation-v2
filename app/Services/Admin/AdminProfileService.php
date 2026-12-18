<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * My profile / Account settings for the signed-in admin: their own details, avatar, password and
 * other browsers. Role, status and permissions are never changed here (Admins and roles does that).
 */
class AdminProfileService
{
    private const AVATAR_DISK = 'public';

    private const AVATAR_DIRECTORY = 'admin-avatars';

    public function __construct(
        private readonly ActivityLogService $activity,
        private readonly StorageUsageService $storageUsage,
    ) {}

    /** @return array{actions_30d: int, actions_total: int, recent: Collection<int, ActivityLog>} */
    public function overview(Admin $admin, int $recent = 8): array
    {
        $own = fn () => ActivityLog::query()->where('causer_type', $admin->getMorphClass())->where('causer_id', $admin->getKey());

        return [
            'actions_30d' => $own()->where('created_at', '>=', now()->subDays(30))->count(),
            'actions_total' => $own()->count(),
            'recent' => $own()->latest('created_at')->latest('id')->limit($recent)->get(['id', 'category', 'event', 'description', 'created_at']),
        ];
    }

    /**
     * @param  array{name: string, email: string, phone: ?string, job_title: ?string, bio: ?string, timezone: ?string}  $data
     */
    public function updateProfile(Admin $admin, array $data, ?UploadedFile $avatar = null, bool $removeAvatar = false): Admin
    {
        $oldAvatar = $admin->avatar_path;
        $newAvatar = $avatar?->store(self::AVATAR_DIRECTORY, self::AVATAR_DISK); // random hashName(), never the client name

        try {
            DB::transaction(function () use ($admin, $data, $newAvatar, $removeAvatar): void {
                $admin->fill($data);

                if ($newAvatar !== null) {
                    $admin->forceFill(['avatar_path' => $newAvatar]);
                } elseif ($removeAvatar) {
                    $admin->forceFill(['avatar_path' => null]);
                }

                $changed = array_keys($admin->getDirty());
                $admin->save();

                if ($changed !== []) {
                    $this->activity->security('admin.profile_updated', "{$admin->email} updated their profile", $admin, ['fields' => $changed], $admin);
                }
            });
        } catch (Throwable $e) {
            if ($newAvatar !== null) {
                Storage::disk(self::AVATAR_DISK)->delete($newAvatar);
            }

            throw $e;
        }

        if ($oldAvatar !== null && $oldAvatar !== $admin->avatar_path) {
            Storage::disk(self::AVATAR_DISK)->delete($oldAvatar);
        }

        if ($oldAvatar !== $admin->avatar_path) {
            $this->storageUsage->flush();
        }

        return $admin;
    }

    /** New password (hashed by the model cast). Other browsers are signed out by the auth.session middleware. */
    public function updatePassword(Admin $admin, string $password): void
    {
        $admin->forceFill(['password' => $password, 'password_changed_at' => now()])->save();
        $this->activity->security('admin.password_changed', "{$admin->email} changed their password", $admin, [], $admin);
    }

    /** Sign out every other browser: re-hashes the password, so their stored session hash no longer matches. */
    public function logoutOtherSessions(Admin $admin, string $currentPassword): void
    {
        Auth::guard('admin')->logoutOtherDevices($currentPassword);
        $this->activity->security('admin.sessions_revoked', "{$admin->email} signed out their other browsers", $admin, [], $admin);
    }
}
