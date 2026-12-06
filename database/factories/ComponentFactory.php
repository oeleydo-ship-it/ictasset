<?php

namespace Database\Factories;

use App\Models\Component;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Component>
 */
class ComponentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true), 'tracking_type' => 'quantity_only', 'total_quantity' => 3, 'available_quantity' => 3, 'status' => 'active',
        ];
    }

    public function serialized(): static
    {
        return $this->state(['tracking_type' => 'serialized'])->afterCreating(function (Component $item): void {
            for ($index = 0; $index < $item->available_quantity; $index++) {
                $item->units()->create(['status' => 'available']);
            }
        });
    }
}
