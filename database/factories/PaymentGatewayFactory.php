<?php

namespace Database\Factories;

use App\Models\PaymentGateway;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentGateway>
 */
class PaymentGatewayFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Stripe',
            'slug' => 'stripe-'.fake()->unique()->numerify('###'),
            'is_enabled' => true,
            'mode' => 'sandbox',
            'credentials' => [
                'secret_key' => 'sk_test_123',
                'publishable_key' => 'pk_test_123',
                'webhook_secret' => 'whsec_test',
            ],
            'instructions' => null,
            'sort_order' => 1,
        ];
    }
}
