<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Money;
use Illuminate\Database\Seeder;

class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::query()->where('email', 'cliente@domisabor.local')->firstOrFail();
        $operator = User::query()->where('email', 'operador@domisabor.local')->firstOrFail();
        $firstDriver = User::query()->where('email', 'repartidor@domisabor.local')->firstOrFail();
        $secondDriver = User::query()->where('email', 'repartidora@domisabor.local')->firstOrFail();

        $address = Address::query()->updateOrCreate(
            ['user_id' => $customer->id, 'label' => 'Casa de demostración'],
            [
                'street' => 'Av. de los Sabores 123, Quito',
                'reference' => 'Casa color crema, junto al parque.',
                'phone' => '0990000000',
                'is_default' => true,
            ],
        );

        $products = Product::query()
            ->whereIn('name', [
                'Patacones con queso',
                'Empanadas de verde',
                'Encebollado',
                'Arroz con camarón',
                'Seco de pollo',
                'Ceviche mixto',
                'Churrasco ecuatoriano',
                'Tres leches',
            ])
            ->get()
            ->keyBy('name');

        $scenarios = [
            [
                'code' => 'DS-DEMO01', 'key' => '00000000-0000-4000-8000-000000000001',
                'product' => 'Patacones con queso', 'status' => OrderStatus::Pendiente, 'driver' => null,
                'days_ago' => 0,
                'history' => [[OrderStatus::Pendiente, $customer->id, 'Pedido de demostración.']],
            ],
            [
                'code' => 'DS-DEMO02', 'key' => '00000000-0000-4000-8000-000000000002',
                'product' => 'Empanadas de verde', 'status' => OrderStatus::Confirmado, 'driver' => null,
                'days_ago' => 1,
                'history' => [
                    [OrderStatus::Pendiente, $customer->id, 'Pedido de demostración.'],
                    [OrderStatus::Confirmado, $operator->id, null],
                ],
            ],
            [
                'code' => 'DS-DEMO03', 'key' => '00000000-0000-4000-8000-000000000003',
                'product' => 'Encebollado', 'status' => OrderStatus::EnPreparacion, 'driver' => null,
                'days_ago' => 2,
                'history' => [
                    [OrderStatus::Pendiente, $customer->id, 'Pedido de demostración.'],
                    [OrderStatus::Confirmado, $operator->id, null],
                    [OrderStatus::EnPreparacion, $operator->id, null],
                ],
            ],
            [
                'code' => 'DS-DEMO04', 'key' => '00000000-0000-4000-8000-000000000004',
                'product' => 'Arroz con camarón', 'status' => OrderStatus::Listo, 'driver' => $firstDriver,
                'days_ago' => 3,
                'history' => [
                    [OrderStatus::Pendiente, $customer->id, 'Pedido de demostración.'],
                    [OrderStatus::Confirmado, $operator->id, null],
                    [OrderStatus::EnPreparacion, $operator->id, null],
                    [OrderStatus::Listo, $operator->id, null],
                ],
            ],
            [
                'code' => 'DS-DEMO05', 'key' => '00000000-0000-4000-8000-000000000005',
                'product' => 'Seco de pollo', 'status' => OrderStatus::EnCamino, 'driver' => $secondDriver,
                'days_ago' => 0,
                'history' => [
                    [OrderStatus::Pendiente, $customer->id, 'Pedido de demostración.'],
                    [OrderStatus::Confirmado, $operator->id, null],
                    [OrderStatus::EnPreparacion, $operator->id, null],
                    [OrderStatus::Listo, $operator->id, null],
                    [OrderStatus::EnCamino, $secondDriver->id, null],
                ],
            ],
            [
                'code' => 'DS-DEMO06', 'key' => '00000000-0000-4000-8000-000000000006',
                'product' => 'Ceviche mixto', 'status' => OrderStatus::Entregado, 'driver' => $firstDriver,
                'days_ago' => 0,
                'history' => [
                    [OrderStatus::Pendiente, $customer->id, 'Pedido de demostración.'],
                    [OrderStatus::Confirmado, $operator->id, null],
                    [OrderStatus::EnPreparacion, $operator->id, null],
                    [OrderStatus::Listo, $operator->id, null],
                    [OrderStatus::EnCamino, $firstDriver->id, null],
                    [OrderStatus::Entregado, $firstDriver->id, null],
                ],
            ],
            [
                'code' => 'DS-DEMO07', 'key' => '00000000-0000-4000-8000-000000000007',
                'product' => 'Churrasco ecuatoriano', 'status' => OrderStatus::Rechazado, 'driver' => null,
                'days_ago' => 4,
                'history' => [
                    [OrderStatus::Pendiente, $customer->id, 'Pedido de demostración.'],
                    [OrderStatus::Rechazado, $operator->id, 'Producto no disponible para la demostración.'],
                ],
            ],
            [
                'code' => 'DS-DEMO08', 'key' => '00000000-0000-4000-8000-000000000008',
                'product' => 'Tres leches', 'status' => OrderStatus::Cancelado, 'driver' => null,
                'days_ago' => 5,
                'history' => [
                    [OrderStatus::Pendiente, $customer->id, 'Pedido de demostración.'],
                    [OrderStatus::Cancelado, $customer->id, null],
                ],
            ],
        ];

        foreach ($scenarios as $scenario) {
            $product = $products->get($scenario['product']);

            if ($product === null) {
                continue;
            }

            $subtotalCents = Money::toCents($product->price);
            $deliveryFeeCents = Money::toCents((string) config('restaurante.delivery_fee', '1.50'));
            $createdAt = now()->subDays($scenario['days_ago'])->subMinutes(45);
            $order = Order::query()->updateOrCreate(
                ['idempotency_key' => $scenario['key']],
                [
                    'public_code' => $scenario['code'],
                    'user_id' => $customer->id,
                    'driver_id' => $scenario['driver']?->id,
                    'status' => $scenario['status'],
                    'payment_method' => PaymentMethod::Efectivo,
                    'subtotal' => Money::fromCents($subtotalCents),
                    'delivery_fee' => Money::fromCents($deliveryFeeCents),
                    'total' => Money::fromCents($subtotalCents + $deliveryFeeCents),
                    'delivery_label' => $address->label,
                    'delivery_street' => $address->street,
                    'delivery_reference' => $address->reference,
                    'delivery_phone' => $address->phone,
                    'notes' => 'Pedido de demostración.',
                    'created_at' => $createdAt,
                ],
            );

            $order->items()->delete();
            $order->statusHistories()->delete();
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => Money::fromCents($subtotalCents),
                'quantity' => 1,
                'line_total' => Money::fromCents($subtotalCents),
                'stock_deducted' => false,
                'stock_restored' => false,
            ]);

            $previousStatus = null;
            foreach ($scenario['history'] as $index => [$status, $actorId, $note]) {
                $history = $order->statusHistories()->create([
                    'from_status' => $previousStatus,
                    'to_status' => $status,
                    'actor_id' => $actorId,
                    'note' => $note,
                ]);
                $history->forceFill(['created_at' => $createdAt->copy()->addMinutes($index * 5)])->save();
                $previousStatus = $status;
            }
        }
    }
}
