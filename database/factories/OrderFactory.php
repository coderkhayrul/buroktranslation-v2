<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ServiceType;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $pages = fake()->numberBetween(1, 6);

        return [
            'customer_name' => fake()->name(),
            'customer_email' => fake()->unique()->safeEmail(),
            'service_type' => ServiceType::Certified,
            'quantity' => $pages,
            'subtotal_cents' => $pages * 2200,
            'discount_cents' => 0,
            'total_cents' => $pages * 2200,
            'currency' => 'USD',
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (): array => [
            'user_id' => $user->id,
            'business_account_id' => $user->business_account_id,
            'customer_name' => trim($user->first_name.' '.$user->last_name),
            'customer_email' => $user->email,
        ]);
    }
}
