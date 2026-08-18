<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => fake()->sentence(),
            'price_monthly' => 29,
            'price_yearly' => 290,
            'currency' => 'USD',
            'max_users' => 10,
            'max_assets' => 500,
            'trial_days' => 14,
            'features' => ['Assets', 'Users', 'Reports'],
            'is_free' => false,
            'is_active' => true,
            'is_featured' => false,
            'sort_order' => 1,
        ];
    }
}
