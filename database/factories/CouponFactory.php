<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'CPN-'.strtoupper(Str::random(6)),
            'name' => fake()->words(2, true).' Discount',
            'type' => 'percent',
            'value' => 20,
            'max_uses' => 100,
            'used_count' => 0,
            'is_active' => true,
        ];
    }
}
