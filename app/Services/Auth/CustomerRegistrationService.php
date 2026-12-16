<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\AccountType;
use App\Enums\TeamRole;
use App\Models\BusinessAccount;
use App\Models\User;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

class CustomerRegistrationService
{
    public function __construct(private readonly ActivityLogService $activity)
    {
    }

    /**
     * @param  array{account_type: string, first_name: string, last_name: string, company?: string|null, email: string, phone?: string|null, password: string, newsletter?: bool}  $data
     */
    public function register(array $data): User
    {
        $type = AccountType::from($data['account_type']);

        $user = DB::transaction(function () use ($data, $type): User {
            $user = User::query()->create([
                'account_type' => $type,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'name' => trim($data['first_name'].' '.$data['last_name']),
                'company_name' => $type === AccountType::Business ? ($data['company'] ?? null) : null,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'newsletter_opt_in' => (bool) ($data['newsletter'] ?? false),
            ]);

            // A business sign-up owns a new business account; the team adds rates and Net-30 later.
            if ($type === AccountType::Business) {
                $account = BusinessAccount::query()->create([
                    'name' => filled($data['company'] ?? null) ? $data['company'] : $user->fullName(),
                    'billing_email' => $user->email,
                    'phone' => $user->phone,
                ]);
                $user->forceFill(['business_account_id' => $account->id, 'team_role' => TeamRole::Owner])->save();
            }

            return $user;
        });

        // Sends the (queued) verification email.
        event(new Registered($user));

        $this->activity->security('customer.registered', 'New '.$type->value.' customer account', $user, ['account_type' => $type->value], $user);

        return $user;
    }
}
