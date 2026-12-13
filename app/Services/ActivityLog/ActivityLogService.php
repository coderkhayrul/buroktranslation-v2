<?php

declare(strict_types=1);

namespace App\Services\ActivityLog;

use App\Enums\ActivityCategory;
use App\Models\ActivityLog;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Records critical admin, order, payment and security events.
 *
 * Writes are synchronous on purpose: an audit row must exist even if the queue is down.
 */
class ActivityLogService
{
    /** Keys that are never stored, at any depth. */
    private const REDACTED_KEYS = ['password', 'password_confirmation', 'current_password', 'token', '_token', 'remember_token', 'card_number', 'cvc', 'cvv'];

    public function __construct(
        private readonly AuthFactory $auth,
        private readonly Request $request,
    ) {
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(
        ActivityCategory $category,
        string $event,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?Model $causer = null,
    ): ActivityLog {
        $causer ??= $this->currentActor();

        return ActivityLog::query()->create([
            'category' => $category,
            'event' => $event,
            'description' => Str::limit($description, 497),
            'causer_type' => $causer?->getMorphClass(),
            'causer_id' => $causer?->getKey(),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $this->redact($properties),
            'ip_address' => $this->request->ip(),
            'user_agent' => Str::limit((string) $this->request->userAgent(), 509),
        ]);
    }

    /** @param array<string, mixed> $properties */
    public function admin(string $event, string $description, ?Model $subject = null, array $properties = [], ?Model $causer = null): ActivityLog
    {
        return $this->log(ActivityCategory::Admin, $event, $description, $subject, $properties, $causer);
    }

    /** @param array<string, mixed> $properties */
    public function security(string $event, string $description, ?Model $subject = null, array $properties = [], ?Model $causer = null): ActivityLog
    {
        return $this->log(ActivityCategory::Security, $event, $description, $subject, $properties, $causer);
    }

    /** @param array<string, mixed> $properties */
    public function order(string $event, string $description, ?Model $subject = null, array $properties = [], ?Model $causer = null): ActivityLog
    {
        return $this->log(ActivityCategory::Order, $event, $description, $subject, $properties, $causer);
    }

    /** @param array<string, mixed> $properties */
    public function payment(string $event, string $description, ?Model $subject = null, array $properties = [], ?Model $causer = null): ActivityLog
    {
        return $this->log(ActivityCategory::Payment, $event, $description, $subject, $properties, $causer);
    }

    /** Staff actions win over customer actions when several guards are signed in. */
    private function currentActor(): ?Model
    {
        foreach (['admin', 'linguist', 'web'] as $guard) {
            $user = $this->auth->guard($guard)->user();

            if ($user instanceof Model) {
                return $user;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function redact(array $data): array
    {
        $clean = Arr::except($data, self::REDACTED_KEYS);

        foreach ($clean as $key => $value) {
            if (is_array($value)) {
                $clean[$key] = $this->redact($value);
            }
        }

        return $clean;
    }
}
