<?php

namespace Database\Factories;

use App\Models\ItemRequest;
use App\Models\RequestItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RequestItem> */
class RequestItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'request_id' => ItemRequest::factory(),
            'item_type' => 'consumable',
            'quantity' => 1,
            'status' => 'pending',
        ];
    }

    public function approved(int $quantity = 1): static
    {
        return $this->state(fn (): array => ['quantity' => $quantity, 'approved_quantity' => $quantity, 'status' => 'approved']);
    }
}
