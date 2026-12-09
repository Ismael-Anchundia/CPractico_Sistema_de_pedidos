<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AddressManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_customer_can_manage_personal_addresses_and_default_is_kept_unique(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $this->actingAs($customer);

        $this->post(route('customer.addresses.store'), [
            'label' => 'Casa',
            'street' => 'Av. de los Shyris 123',
            'reference' => 'Frente al parque',
            'phone' => '0991234567',
            'is_default' => 0,
        ])->assertRedirect(route('customer.addresses.index'));

        $firstAddress = Address::query()->where('label', 'Casa')->firstOrFail();
        $this->assertTrue($firstAddress->is_default);

        $this->post(route('customer.addresses.store'), [
            'label' => 'Trabajo',
            'street' => 'Calle Falsa 456',
            'reference' => 'Edificio azul, piso 2',
            'phone' => '0987654321',
            'is_default' => 1,
        ])->assertRedirect(route('customer.addresses.index'));

        $secondAddress = Address::query()->where('label', 'Trabajo')->firstOrFail();
        $this->assertFalse($firstAddress->fresh()->is_default);
        $this->assertTrue($secondAddress->is_default);

        $this->put(route('customer.addresses.update', $firstAddress), [
            'label' => 'Casa actualizada',
            'street' => 'Av. de los Shyris 789',
            'reference' => 'Junto a la farmacia',
            'phone' => '0990000000',
            'is_default' => 1,
        ])->assertRedirect(route('customer.addresses.index'));

        $this->assertTrue($firstAddress->fresh()->is_default);
        $this->assertFalse($secondAddress->fresh()->is_default);

        $this->delete(route('customer.addresses.destroy', $firstAddress))->assertRedirect(route('customer.addresses.index'));
        $this->assertTrue($secondAddress->fresh()->is_default);
    }

    public function test_customer_cannot_read_or_change_another_customers_address(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Cliente]);
        $otherCustomer = User::factory()->create(['role' => UserRole::Cliente]);
        $address = Address::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($otherCustomer)
            ->get(route('customer.addresses.edit', $address))
            ->assertForbidden();

        $this->put(route('customer.addresses.update', $address), [
            'label' => 'Casa',
            'street' => 'Otra calle',
            'reference' => 'Referencia',
            'phone' => '0991111111',
            'is_default' => 1,
        ])->assertForbidden();

        $this->assertSame($address->street, $address->fresh()->street);
    }

    public function test_guest_cannot_open_address_book(): void
    {
        $this->get(route('customer.addresses.index'))->assertRedirectToRoute('login');
    }
}
