<?php

namespace Database\Factories;

use App\Models\Accessory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Accessory>
 */
class AccessoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true), 'tracking_type' => 'quantity_only', 'issue_type' => 'returnable', 'total_quantity' => 3, 'available_quantity' => 3, 'min_stock_level' => 0, 'status' => 'active',
        ];
    }

    public function serialized(): static
    {
        return $this->state(['tracking_type' => 'serialized'])->afterCreating(function (Accessory $item): void {
            for ($index = 0; $index < $item->available_quantity; $index++) {
                $item->units()->create(['status' => 'available']);
            }
        });
    }
}
