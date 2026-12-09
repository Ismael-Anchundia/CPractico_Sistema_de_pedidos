<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function allowedStaffTransitions(): array
    {
        return [
            'confirm' => [OrderStatus::Pendiente, OrderStatus::Confirmado, null, false],
            'reject with reason' => [OrderStatus::Pendiente, OrderStatus::Rechazado, 'Producto agotado', false],
            'start preparation' => [OrderStatus::Confirmado, OrderStatus::EnPreparacion, null, false],
            'cancel confirmed order with reason' => [OrderStatus::Confirmado, OrderStatus::Cancelado, 'Cliente no responde', false],
            'mark ready' => [OrderStatus::EnPreparacion, OrderStatus::Listo, null, false],
            'cancel preparation with reason' => [OrderStatus::EnPreparacion, OrderStatus::Cancelado, 'Incidente en cocina', false],
            'dispatch assigned order' => [OrderStatus::Listo, OrderStatus::EnCamino, null, true],
            'complete delivery' => [OrderStatus::EnCamino, OrderStatus::Entregado, null, true],
        ];
    }

    #[DataProvider('allowedStaffTransitions')]
    public function test_staff_transition_updates_order_and_records_actor_and_history(
        OrderStatus $from,
        OrderStatus $to,
        ?string $note,
        bool $needsDriver,
    ): void {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $operator = User::factory()->create(['role' => UserRole::Operador]);
        $driver = $needsDriver ? User::factory()->create(['role' => UserRole::Repartidor]) : null;
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'driver_id' => $driver?->id,
            'status' => $from,
        ]);

        $response = $this->actingAs($operator)->patch(route('staff.orders.update-status', $order), array_filter([
            'status' => $to->value,
            'note' => $note,
        ], fn ($value): bool => $value !== null));

        $response->assertRedirect(route('staff.orders.show', $order));
        $this->assertSame($to, $order->fresh()->status);
        $history = OrderStatusHistory::query()->where('order_id', $order->id)->sole();
        $this->assertSame($from, $history->from_status);
        $this->assertSame($to, $history->to_status);
        $this->assertSame($operator->id, $history->actor_id);
        $this->assertSame($note, $history->note);
        $this->assertNotNull($history->created_at);
    }

    public function test_invalid_transition_is_rejected_without_changing_order_or_history(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operador]);
        $order = Order::factory()->create(['status' => OrderStatus::Pendiente]);

        $this->actingAs($operator)
            ->patch(route('staff.orders.update-status', $order), ['status' => OrderStatus::Listo->value])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Pendiente, $order->fresh()->status);
        $this->assertDatabaseCount('order_status_histories', 0);
    }

    public function test_staff_reason_is_required_and_failure_does_not_write_history(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operador]);
        $order = Order::factory()->create(['status' => OrderStatus::Pendiente]);

        $this->actingAs($operator)
            ->patch(route('staff.orders.update-status', $order), ['status' => OrderStatus::Rechazado->value])
            ->assertSessionHasErrors(['note' => 'Indica el motivo para rechazar o cancelar el pedido.']);

        $this->assertSame(OrderStatus::Pendiente, $order->fresh()->status);
        $this->assertDatabaseCount('order_status_histories', 0);
    }

    public function test_order_cannot_be_marked_en_route_without_an_assigned_driver(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operador]);
        $order = Order::factory()->create(['status' => OrderStatus::Listo, 'driver_id' => null]);

        $this->actingAs($operator)
            ->patch(route('staff.orders.update-status', $order), ['status' => OrderStatus::EnCamino->value])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Listo, $order->fresh()->status);
        $this->assertDatabaseCount('order_status_histories', 0);
    }

    public function test_customer_can_cancel_pending_order_and_sees_the_status_timeline(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $order = Order::factory()->create(['user_id' => $customer->id, 'status' => OrderStatus::Pendiente]);

        $this->actingAs($customer)
            ->post(route('customer.orders.cancel', $order))
            ->assertRedirect(route('customer.orders.show', $order));

        $this->assertSame(OrderStatus::Cancelado, $order->fresh()->status);
        $history = OrderStatusHistory::query()->where('order_id', $order->id)->sole();
        $this->assertSame($customer->id, $history->actor_id);
        $this->assertSame(OrderStatus::Cancelado, $history->to_status);

        $this->get(route('customer.orders.show', $order))->assertOk()->assertSee('Cancelado')->assertSee($customer->name)->assertDontSee('Cancelar pedido');
    }

    public function test_customer_cannot_cancel_another_customers_order(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $order = Order::factory()->create(['status' => OrderStatus::Pendiente]);

        $this->actingAs($customer)->post(route('customer.orders.cancel', $order))->assertForbidden();

        $this->assertSame(OrderStatus::Pendiente, $order->fresh()->status);
        $this->assertDatabaseCount('order_status_histories', 0);
    }

    public function test_operator_queue_filters_by_status_and_date(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operador]);
        $olderOrder = Order::factory()->create(['status' => OrderStatus::Pendiente, 'created_at' => now()->subDay()]);
        $newerOrder = Order::factory()->create(['status' => OrderStatus::Pendiente, 'created_at' => now()]);
        Order::factory()->create(['status' => OrderStatus::Confirmado, 'created_at' => now()]);

        $response = $this->actingAs($operator)->get(route('staff.orders.index', [
            'status' => OrderStatus::Pendiente->value,
            'date' => now()->toDateString(),
        ]));

        $response->assertOk()->assertSee($newerOrder->public_code)->assertDontSee($olderOrder->public_code);
    }

    public function test_operator_queue_orders_matching_orders_oldest_first(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operador]);
        $olderOrder = Order::factory()->create(['created_at' => now()->subDay()]);
        $newerOrder = Order::factory()->create(['created_at' => now()]);

        $response = $this->actingAs($operator)->get(route('staff.orders.index'));
        $content = $response->assertOk()->getContent();

        $this->assertLessThan(strpos($content, $newerOrder->public_code), strpos($content, $olderOrder->public_code));
    }

    public function test_customer_cannot_open_staff_order_queue(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);

        $this->actingAs($customer)->get(route('staff.orders.index'))->assertForbidden();
    }
}
