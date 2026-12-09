<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_code' => 'DS-'.strtoupper(fake()->unique()->bothify('??????')),
            'user_id' => User::factory(),
            'driver_id' => null,
            'status' => OrderStatus::Pendiente,
            'payment_method' => PaymentMethod::Efectivo,
            'subtotal' => '10.00',
            'delivery_fee' => '1.50',
            'total' => '11.50',
            'delivery_label' => 'Casa',
            'delivery_street' => fake()->streetAddress(),
            'delivery_reference' => fake()->sentence(),
            'delivery_phone' => fake()->numerify('09########'),
            'notes' => null,
            'idempotency_key' => fake()->unique()->uuid(),
        ];
    }
}
