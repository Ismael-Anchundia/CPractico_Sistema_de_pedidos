<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Policies\OrderPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OrderPolicyTest extends TestCase
{
    public static function roles(): array
    {
        return array_map(fn (UserRole $role): array => [$role], UserRole::cases());
    }

    #[DataProvider('roles')]
    public function test_only_customers_can_list_or_create_orders(UserRole $role): void
    {
        $user = new User;
        $user->role = $role;
        $policy = new OrderPolicy;

        $this->assertSame($role === UserRole::Cliente, $policy->viewAny($user));
        $this->assertSame($role === UserRole::Cliente, $policy->create($user));
    }

    public function test_customer_can_view_only_their_own_order(): void
    {
        $customer = new User;
        $customer->id = 17;
        $customer->role = UserRole::Cliente;
        $ownOrder = new Order(['user_id' => 17]);
        $foreignOrder = new Order(['user_id' => 23]);
        $policy = new OrderPolicy;

        $this->assertTrue($policy->view($customer, $ownOrder));
        $this->assertFalse($policy->view($customer, $foreignOrder));
    }
}
