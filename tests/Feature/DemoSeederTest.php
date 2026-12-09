<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_demo_seeder_creates_orders_in_every_status_and_is_idempotent(): void
    {
        $this->seed();

        $this->assertDatabaseCount('orders', 8);
        $this->assertDatabaseCount('order_items', 8);
        $this->assertDatabaseCount('order_status_histories', 25);
        $this->assertDatabaseHas('orders', [
            'public_code' => 'DS-DEMO04',
            'status' => OrderStatus::Listo->value,
        ]);
        $this->assertNotNull(Order::query()->where('public_code', 'DS-DEMO04')->value('driver_id'));
        $this->assertNotNull(Order::query()->where('public_code', 'DS-DEMO05')->value('driver_id'));
        $this->assertDatabaseHas('orders', [
            'public_code' => 'DS-DEMO06',
            'status' => OrderStatus::Entregado->value,
        ]);

        $this->seed();

        $this->assertDatabaseCount('orders', 8);
        $this->assertDatabaseCount('order_items', 8);
        $this->assertDatabaseCount('order_status_histories', 25);
        $this->assertSame(
            collect(OrderStatus::cases())->pluck('value')->sort()->values()->all(),
            Order::query()->get()->pluck('status')->map(fn (OrderStatus $status): string => $status->value)->unique()->sort()->values()->all(),
        );
    }
}
