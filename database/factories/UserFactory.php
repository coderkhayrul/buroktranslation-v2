<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccountType;
use App\Enums\TeamRole;
use App\Models\BusinessAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $first = fake()->firstName();
        $last = fake()->lastName();

        return [
            'first_name' => $first,
            'last_name' => $last,
            'name' => $first.' '.$last,
            'account_type' => AccountType::Personal,
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password123'),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    public function business(): static
    {
        return $this->state(fn (array $attributes): array => [
            'account_type' => AccountType::Business,
            'company_name' => fake()->company(),
        ])->afterCreating(function (User $user): void {
            // A business customer owns a business account named after the company.
            if ($user->business_account_id === null) {
                $account = BusinessAccount::query()->create(['name' => $user->company_name, 'billing_email' => $user->email]);
                $user->forceFill(['business_account_id' => $account->id, 'team_role' => TeamRole::Owner])->save();
            }
        });
    }
}
