<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\DiscountType;
use App\Models\PromoCode;
use Illuminate\Database\Seeder;

/** WELCOME10 (10% off), the code the website design advertises. */
class PromoCodeSeeder extends Seeder
{
    public function run(): void
    {
        PromoCode::query()->firstOrCreate(['code' => 'WELCOME10'], [
            'description' => '10% off a first order (from the website design).',
            'discount_type' => DiscountType::Percent,
            'discount_value' => '10.00',
            'is_active' => true,
        ]);
    }
}
