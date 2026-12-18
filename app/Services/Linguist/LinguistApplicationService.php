<?php

declare(strict_types=1);

namespace App\Services\Linguist;

use App\Enums\LinguistApplicationStatus;
use App\Enums\LinguistStatus;
use App\Models\Admin;
use App\Models\Linguist;
use App\Models\LinguistApplication;
use App\Notifications\Linguist\ApplicationApproved;
use App\Notifications\Linguist\ApplicationRejected;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\Admin\AdminNotificationService;
use App\Services\Admin\StorageUsageService;
use App\Enums\AdminNotificationType;

/**
 * Applications from the "Become a translator" page: submit -> approve (creates the linguist account) or reject.
 */
class LinguistApplicationService
{
    private const CV_DIRECTORY = 'linguist-cvs';

    public function __construct(
        private readonly ActivityLogService $activity,
        private readonly LinguistProfileService $profiles,
        private readonly AdminNotificationService $adminAlerts,
        private readonly StorageUsageService $storageUsage,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated fields (see SubmitLinguistApplicationRequest::applicationData)
     *
     * @throws ValidationException when this email already has an open application or an account
     */
    public function submit(array $data, UploadedFile $cv, ?string $ip): LinguistApplication
    {
        $email = mb_strtolower($data['email']);

        if (Linguist::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'This email already has a linguist account. Sign in to the linguist portal instead.']);
        }

        if (LinguistApplication::query()->where('email', $email)->where('status', LinguistApplicationStatus::Pending->value)->exists()) {
            throw ValidationException::withMessages(['email' => 'We already have an application from this email and will reply within 7 days.']);
        }

        // Random file name on the private disk; the original name is only kept (cleaned) for display.
        $path = $cv->store(self::CV_DIRECTORY, 'local');

        try {
            return DB::transaction(function () use ($data, $email, $cv, $path, $ip): LinguistApplication {
                $application = new LinguistApplication([...$data, 'email' => $email]);
                $application->forceFill([
                    'reference' => $this->newReference(),
                    'cv_path' => $path,
                    'cv_name' => $this->cleanName($cv->getClientOriginalName(), $cv->extension()),
                    'status' => LinguistApplicationStatus::Pending,
                    'ip_address' => $ip,
                ])->save();

                $this->adminAlerts->notify(
                    AdminNotificationType::LinguistApplication,
                    'New translator application from :strong.',
                    (string) $application->full_name,
                    route('admin.linguist-applications.show', $application, false),
                );

                $this->storageUsage->flush();

                return $application;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);

            throw $e;
        }
    }

    /**
     * @param  array{q: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, LinguistApplication>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $status = LinguistApplicationStatus::tryFrom((string) $filters['status']);

        return LinguistApplication::query()
            ->when($filters['q'], function (Builder $query, string $q): void {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner->where('full_name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('reference', $q));
            })
            ->when($status, fn (Builder $query, LinguistApplicationStatus $s) => $query->where('status', $s->value))
            // The queue: oldest first. History: newest first.
            ->when($status === LinguistApplicationStatus::Pending, fn (Builder $q) => $q->oldest(), fn (Builder $q) => $q->latest())
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $counts = LinguistApplication::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($n): int => (int) $n)->all();

        return ['all' => array_sum($counts), ...$counts];
    }

    public function pendingCount(): int
    {
        return LinguistApplication::query()->where('status', LinguistApplicationStatus::Pending->value)->count();
    }

    /**
     * Create the approved linguist account from the application and email a link to choose a password.
     *
     * @throws ValidationException
     */
    public function approve(LinguistApplication $application, Admin $by, ?string $note = null): Linguist
    {
        $linguist = DB::transaction(function () use ($application, $by, $note): Linguist {
            $application = LinguistApplication::query()->lockForUpdate()->findOrFail($application->id);

            if ($application->status !== LinguistApplicationStatus::Pending) {
                throw ValidationException::withMessages(['application' => 'This application has already been decided.']);
            }

            if (Linguist::query()->where('email', $application->email)->exists()) {
                throw ValidationException::withMessages(['application' => 'A linguist account with this email already exists.']);
            }

            [$first, $last] = $application->splitName();
            $linguist = new Linguist([
                'first_name' => $first,
                'last_name' => $last,
                'email' => $application->email,
                'phone' => $application->phone,
                'country' => $application->country,
                'specializations' => $application->specializations,
                // Unusable until the linguist chooses one through the emailed link.
                'password' => Str::random(64),
            ]);
            $linguist->forceFill(['status' => LinguistStatus::Approved, 'approved_at' => now(), 'approved_by' => $by->id])->save();
            $this->profiles->syncPairs($linguist, $application->language_pairs ?? []);

            $application->forceFill([
                'status' => LinguistApplicationStatus::Approved,
                'reviewed_by' => $by->id,
                'reviewed_at' => now(),
                'decision_note' => $note,
                'linguist_id' => $linguist->id,
            ])->save();

            $this->activity->admin('linguist_application.approved', "{$by->name} approved linguist application {$application->reference}", $linguist, ['reference' => $application->reference], $by);

            return $linguist;
        });

        $token = Password::broker('linguists')->createToken($linguist);
        $linguist->notify(new ApplicationApproved($application->reference, $token));

        return $linguist;
    }

    /** @throws ValidationException */
    public function reject(LinguistApplication $application, Admin $by, string $note, bool $notify): LinguistApplication
    {
        $application = DB::transaction(function () use ($application, $by, $note): LinguistApplication {
            $application = LinguistApplication::query()->lockForUpdate()->findOrFail($application->id);

            if ($application->status !== LinguistApplicationStatus::Pending) {
                throw ValidationException::withMessages(['application' => 'This application has already been decided.']);
            }

            $application->forceFill(['status' => LinguistApplicationStatus::Rejected, 'reviewed_by' => $by->id, 'reviewed_at' => now(), 'decision_note' => $note])->save();
            $this->activity->admin('linguist_application.rejected', "{$by->name} rejected linguist application {$application->reference}", $application, ['reference' => $application->reference], $by);

            return $application;
        });

        if ($notify) {
            // The note is internal; the applicant gets the standard text only.
            Notification::route('mail', $application->email)->notify(new ApplicationRejected($application->splitName()[0], $application->reference));
        }

        return $application;
    }

    public function downloadCv(LinguistApplication $application): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($application->cv_path), 404);

        return Storage::disk('local')->download($application->cv_path, $application->cv_name);
    }

    private function newReference(): string
    {
        do {
            $reference = 'LN-'.random_int(10000, 99999);
        } while (LinguistApplication::query()->where('reference', $reference)->exists());

        return $reference;
    }

    /** Display name only: letters, digits, spaces, dot, dash and underscore, with the validated extension. */
    private function cleanName(string $name, ?string $extension): string
    {
        $base = trim((string) preg_replace('/[^\pL\pN ._-]+/u', '', pathinfo($name, PATHINFO_FILENAME)));

        return mb_substr($base !== '' ? $base : 'cv', 0, 100).'.'.($extension ?: 'pdf');
    }
}
