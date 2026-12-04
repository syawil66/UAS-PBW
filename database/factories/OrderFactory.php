<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'customer_name' => fake()->name(),
            'customer_phone' => '08'.fake()->numerify('##########'),
            'customer_address' => fake()->address(),
            'delivery_type' => 'deliver',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'total_price' => 0,
            'status' => 'pending',
        ];
    }
}
