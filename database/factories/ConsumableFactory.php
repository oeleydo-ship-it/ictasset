<?php

namespace Database\Factories;

use App\Models\Consumable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consumable>
 */
class ConsumableFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true), 'category_id' => CategoryFactory::new(), 'location_id' => LocationFactory::new(), 'total_quantity' => 3, 'available_quantity' => 3, 'status' => 'active',
        ];
    }
}
