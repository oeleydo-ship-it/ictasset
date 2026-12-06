<?php

namespace Database\Factories;

use App\Models\ItemRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ItemRequest> */
class ItemRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'request_number' => fake()->unique()->bothify('REQ-############'),
            'requested_by' => User::factory(),
            'request_type' => 'consumable',
            'priority' => 'medium',
            'status' => 'submitted',
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => ['status' => 'approved']);
    }
}
