<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\User;
use App\Policies\AddressPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AddressPolicyTest extends TestCase
{
    public static function roles(): array
    {
        return array_map(fn (UserRole $role): array => [$role], UserRole::cases());
    }

    #[DataProvider('roles')]
    public function test_only_customers_can_list_or_create_addresses(UserRole $role): void
    {
        $user = new User;
        $user->role = $role;
        $policy = new AddressPolicy;

        $this->assertSame($role === UserRole::Cliente, $policy->viewAny($user));
        $this->assertSame($role === UserRole::Cliente, $policy->create($user));
    }

    public function test_customer_can_manage_only_their_own_address(): void
    {
        $customer = new User;
        $customer->id = 17;
        $customer->role = UserRole::Cliente;
        $ownAddress = new Address(['user_id' => 17]);
        $foreignAddress = new Address(['user_id' => 23]);
        $policy = new AddressPolicy;

        $this->assertTrue($policy->view($customer, $ownAddress));
        $this->assertTrue($policy->update($customer, $ownAddress));
        $this->assertTrue($policy->delete($customer, $ownAddress));
        $this->assertFalse($policy->view($customer, $foreignAddress));
        $this->assertFalse($policy->update($customer, $foreignAddress));
        $this->assertFalse($policy->delete($customer, $foreignAddress));
    }
}
