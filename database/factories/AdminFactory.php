<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Admin;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Admin>
 */
class AdminFactory extends Factory
{
    protected $model = Admin::class;

    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => fn (): int => Role::query()->where('slug', Role::SUPPORT_REVIEWER)->value('id')
                ?? Role::query()->create(['name' => 'Support/Reviewer', 'slug' => Role::SUPPORT_REVIEWER])->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('Password123456'),
            'is_active' => true,
        ];
    }

    public function role(string $slug): static
    {
        return $this->state(fn (array $attributes): array => [
            'role_id' => Role::query()->where('slug', $slug)->firstOrFail()->id,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
