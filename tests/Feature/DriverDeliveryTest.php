<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DriverDeliveryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_demo_seeder_includes_two_driver_accounts(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', [
            'email' => 'repartidor@domisabor.local',
            'role' => UserRole::Repartidor->value,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'repartidora@domisabor.local',
            'role' => UserRole::Repartidor->value,
        ]);
    }

    public function test_operator_assigns_a_repartidor_to_a_ready_order(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operador]);
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $driver = User::factory()->create(['role' => UserRole::Repartidor]);
        $order = Order::factory()->create(['user_id' => $customer->id, 'status' => OrderStatus::Listo]);

        $this->actingAs($operator)
            ->patch(route('staff.orders.assign-driver', $order), ['driver_id' => $driver->id])
            ->assertRedirect(route('staff.orders.show', $order));

        $this->assertSame($driver->id, $order->fresh()->driver_id);
        $this->assertDatabaseCount('order_status_histories', 0);
    }

    public function test_assignment_rejects_an_account_without_driver_role(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operador]);
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $order = Order::factory()->create(['status' => OrderStatus::Listo]);

        $this->actingAs($operator)
            ->patch(route('staff.orders.assign-driver', $order), ['driver_id' => $customer->id])
            ->assertSessionHasErrors(['driver_id' => 'Selecciona una cuenta con rol de repartidor.']);

        $this->assertNull($order->fresh()->driver_id);
    }

    public function test_staff_cannot_assign_driver_before_order_is_ready(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operador]);
        $driver = User::factory()->create(['role' => UserRole::Repartidor]);
        $order = Order::factory()->create(['status' => OrderStatus::EnPreparacion]);

        $this->actingAs($operator)
            ->patch(route('staff.orders.assign-driver', $order), ['driver_id' => $driver->id])
            ->assertForbidden();

        $this->assertNull($order->fresh()->driver_id);
    }

    public function test_driver_queue_contains_only_their_active_assigned_orders(): void
    {
        $driver = User::factory()->create(['role' => UserRole::Repartidor]);
        $otherDriver = User::factory()->create(['role' => UserRole::Repartidor]);
        $ownOrder = Order::factory()->create(['driver_id' => $driver->id, 'status' => OrderStatus::Listo]);
        $otherOrder = Order::factory()->create(['driver_id' => $otherDriver->id, 'status' => OrderStatus::EnCamino]);
        Order::factory()->create(['driver_id' => $driver->id, 'status' => OrderStatus::Entregado]);

        $response = $this->actingAs($driver)->get(route('driver.orders.index'));

        $response->assertOk()->assertSee($ownOrder->public_code)->assertDontSee($otherOrder->public_code);
    }

    public function test_driver_cannot_open_an_order_assigned_to_another_driver(): void
    {
        $driver = User::factory()->create(['role' => UserRole::Repartidor]);
        $otherDriver = User::factory()->create(['role' => UserRole::Repartidor]);
        $order = Order::factory()->create(['driver_id' => $otherDriver->id, 'status' => OrderStatus::Listo]);

        $this->actingAs($driver)->get(route('driver.orders.show', $order))->assertNotFound();
        $this->patch(route('driver.orders.update-status', $order), ['status' => OrderStatus::EnCamino->value])->assertForbidden();
        $this->assertSame(OrderStatus::Listo, $order->fresh()->status);
    }

    public function test_customer_cannot_open_driver_queue(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);

        $this->actingAs($customer)->get(route('driver.orders.index'))->assertForbidden();
    }

    public function test_assigned_driver_cannot_skip_the_en_route_status(): void
    {
        $driver = User::factory()->create(['role' => UserRole::Repartidor]);
        $order = Order::factory()->create(['driver_id' => $driver->id, 'status' => OrderStatus::Listo]);

        $this->actingAs($driver)
            ->patch(route('driver.orders.update-status', $order), ['status' => OrderStatus::Entregado->value])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Listo, $order->fresh()->status);
        $this->assertDatabaseCount('order_status_histories', 0);
    }

    public function test_assigned_driver_marks_order_en_route_and_delivered_with_history(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $driver = User::factory()->create(['role' => UserRole::Repartidor]);
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'driver_id' => $driver->id,
            'status' => OrderStatus::Listo,
        ]);

        $this->actingAs($driver)
            ->patch(route('driver.orders.update-status', $order), ['status' => OrderStatus::EnCamino->value])
            ->assertRedirect(route('driver.orders.show', $order));

        $this->assertSame(OrderStatus::EnCamino, $order->fresh()->status);
        $firstHistory = OrderStatusHistory::query()->where('order_id', $order->id)->sole();
        $this->assertSame($driver->id, $firstHistory->actor_id);
        $this->assertSame(OrderStatus::Listo, $firstHistory->from_status);
        $this->assertSame(OrderStatus::EnCamino, $firstHistory->to_status);

        $this->patch(route('driver.orders.update-status', $order), ['status' => OrderStatus::Entregado->value])
            ->assertRedirect(route('driver.orders.index'));

        $this->assertSame(OrderStatus::Entregado, $order->fresh()->status);
        $this->assertDatabaseCount('order_status_histories', 2);
        $this->actingAs($customer)->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('En camino')
            ->assertSee('Entregado')
            ->assertSee($driver->name);
    }
}
