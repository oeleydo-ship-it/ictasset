<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'plan_id' => Plan::factory(),
            'subtotal' => 49,
            'discount' => 0,
            'tax' => 0,
            'total' => 49,
            'currency' => 'USD',
            'status' => 'pending',
            'gateway' => 'stripe',
        ];
    }
}
