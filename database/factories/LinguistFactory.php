<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LinguistStatus;
use App\Models\Linguist;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Linguist>
 */
class LinguistFactory extends Factory
{
    protected $model = Linguist::class;

    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('Password123456'),
        ];
    }

    public function status(LinguistStatus $status): static
    {
        return $this->afterMaking(function (Linguist $linguist) use ($status): void {
            // status is not mass assignable; it changes only through LinguistAccountService.
            $linguist->status = $status;
            $linguist->approved_at = $status === LinguistStatus::Approved ? now() : null;
            $linguist->suspended_at = $status === LinguistStatus::Suspended ? now() : null;
        });
    }
}
