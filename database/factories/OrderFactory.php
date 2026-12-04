<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 40, 900);

        return [
            'user_id' => User::factory(),
            'order_number' => 'LUM-'.now()->format('Ymd').'-'.strtoupper(fake()->unique()->bothify('######')),
            'subtotal' => $subtotal,
            'shipping_cost' => 0,
            'total' => $subtotal,
            'status' => 'paid',
            'payment_status' => 'paid',
            'payment_method' => 'sslcommerz',
            'transaction_id' => strtoupper(fake()->bothify('SSL-########')),
            'payment_payload' => ['gateway' => 'sslcommerz-demo', 'result' => 'success'],
            'shipping_name' => fake()->name(),
            'shipping_phone' => fake()->numerify('01#########'),
            'shipping_address' => fake()->address(),
            'shipping_city' => fake()->city(),
            'notes' => null,
            'placed_at' => now(),
        ];
    }
}
