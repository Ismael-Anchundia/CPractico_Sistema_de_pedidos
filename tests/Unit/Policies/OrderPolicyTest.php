<?php

namespace Tests\Unit\Policies;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Policies\OrderPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OrderPolicyTest extends TestCase
{
    public static function rolePermissions(): array
    {
        return [
            'customer' => [UserRole::Cliente, true, true, false],
            'operator' => [UserRole::Operador, true, false, true],
            'driver' => [UserRole::Repartidor, false, false, false],
            'administrator' => [UserRole::Administrador, true, false, true],
        ];
    }

    #[DataProvider('rolePermissions')]
    public function test_role_permissions_for_listing_creating_and_updating_orders(
        UserRole $role,
        bool $canViewAny,
        bool $canCreate,
        bool $canUpdate,
    ): void {
        $user = new User;
        $user->role = $role;
        $order = new Order(['driver_id' => 20]);
        $user->id = 17;
        $policy = new OrderPolicy;

        $this->assertSame($canViewAny, $policy->viewAny($user));
        $this->assertSame($canCreate, $policy->create($user));
        $this->assertSame($canUpdate, $policy->update($user, $order));
    }

    public function test_customer_can_view_and_cancel_only_their_own_pending_order(): void
    {
        $customer = new User;
        $customer->id = 17;
        $customer->role = UserRole::Cliente;
        $ownOrder = new Order(['user_id' => 17, 'status' => OrderStatus::Pendiente]);
        $foreignOrder = new Order(['user_id' => 23, 'status' => OrderStatus::Pendiente]);
        $policy = new OrderPolicy;

        $this->assertTrue($policy->view($customer, $ownOrder));
        $this->assertTrue($policy->cancel($customer, $ownOrder));
        $this->assertFalse($policy->view($customer, $foreignOrder));
        $this->assertFalse($policy->cancel($customer, $foreignOrder));
        $ownOrder->status = OrderStatus::Confirmado;
        $this->assertFalse($policy->cancel($customer, $ownOrder));
    }

    public function test_staff_can_view_any_order_and_driver_can_view_only_assigned_order(): void
    {
        $order = new Order(['user_id' => 30, 'driver_id' => 17, 'status' => OrderStatus::Listo]);
        $operator = new User;
        $operator->role = UserRole::Operador;
        $driver = new User;
        $driver->id = 17;
        $driver->role = UserRole::Repartidor;
        $otherDriver = new User;
        $otherDriver->id = 18;
        $otherDriver->role = UserRole::Repartidor;
        $policy = new OrderPolicy;

        $this->assertTrue($policy->view($operator, $order));
        $this->assertTrue($policy->view($driver, $order));
        $this->assertFalse($policy->view($otherDriver, $order));
        $this->assertTrue($policy->update($driver, $order));
        $this->assertFalse($policy->update($otherDriver, $order));
        $this->assertTrue($policy->assignDriver($operator, $order));
        $order->status = OrderStatus::EnCamino;
        $this->assertFalse($policy->assignDriver($operator, $order));
    }
}
