<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Models\User;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Support\Str;

/** A customer's own profile: name, phone, newsletter, shipping address and password. */
class ProfileService
{
    public function __construct(private readonly ActivityLogService $activity) {}

    /** @param array{first_name: string, last_name: string, phone?: ?string, newsletter_opt_in: bool} $data */
    public function updateProfile(User $user, array $data): User
    {
        $user->fill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'name' => trim($data['first_name'].' '.$data['last_name']),
            'phone' => $data['phone'] ?? null,
            'newsletter_opt_in' => $data['newsletter_opt_in'],
        ])->save();

        return $user;
    }

    /** @param array<string, ?string> $data */
    public function updateShipping(User $user, array $data): User
    {
        $user->fill(array_intersect_key($data, array_flip(['ship_address_line', 'ship_city', 'ship_postal_code', 'ship_country'])))->save();

        return $user;
    }

    /** New password; "remember me" on other devices stops working. The caller keeps this session signed in. */
    public function updatePassword(User $user, #[\SensitiveParameter] string $password): void
    {
        $user->forceFill(['password' => $password])->setRememberToken(Str::random(60));
        $user->save();

        $this->activity->security('customer.password_changed', "{$user->email} changed their password", $user, [], $user);
    }
}
