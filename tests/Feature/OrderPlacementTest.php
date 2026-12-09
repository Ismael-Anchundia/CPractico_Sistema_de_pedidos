<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderPlacementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_customer_creates_order_using_server_prices_and_address_snapshot(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $address = Address::factory()->create([
            'user_id' => $customer->id,
            'label' => 'Casa',
            'street' => 'Calle Robles 123',
            'reference' => 'Puerta verde',
            'phone' => '0991234567',
        ]);
        $product = Product::factory()->for(Category::factory())->create([
            'name' => 'Ceviche mixto',
            'price' => '8.25',
            'stock' => 2,
        ]);

        $this->actingAs($customer)
            ->post(route('customer.cart.items.store'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect(route('customer.cart.index'));

        $idempotencyKey = (string) Str::uuid();
        $this->post(route('customer.orders.store'), [
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::Transferencia->value,
            'notes' => 'Sin ají',
            'idempotency_key' => $idempotencyKey,
            'subtotal' => '0.01',
            'delivery_fee' => '0.00',
            'total' => '0.01',
        ])->assertRedirect();

        $order = Order::query()->with(['items', 'statusHistories'])->firstOrFail();
        $this->assertSame(OrderStatus::Pendiente, $order->status);
        $this->assertSame(PaymentMethod::Transferencia, $order->payment_method);
        $this->assertSame('16.50', $order->subtotal);
        $this->assertSame('1.50', $order->delivery_fee);
        $this->assertSame('18.00', $order->total);
        $this->assertSame('Casa', $order->delivery_label);
        $this->assertSame('Calle Robles 123', $order->delivery_street);
        $this->assertSame('Puerta verde', $order->delivery_reference);
        $this->assertSame('0991234567', $order->delivery_phone);
        $this->assertSame('Sin ají', $order->notes);
        $this->assertSame(1, $order->items->count());
        $this->assertSame('Ceviche mixto', $order->items->first()->product_name);
        $this->assertSame('8.25', $order->items->first()->unit_price);
        $this->assertSame(2, $order->items->first()->quantity);
        $this->assertSame('16.50', $order->items->first()->line_total);
        $this->assertSame(1, $order->statusHistories->count());
        $this->assertSame(OrderStatus::Pendiente, $order->statusHistories->first()->to_status);
        $this->assertSame($customer->id, $order->statusHistories->first()->actor_id);
        $this->assertArrayNotHasKey($product->id, session('cart', []));
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertTrue($order->items->first()->stock_deducted);
        $this->assertFalse($order->items->first()->stock_restored);
    }

    public function test_repeated_confirmation_with_same_key_returns_the_existing_order(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $product = Product::factory()->for(Category::factory())->create();
        $key = (string) Str::uuid();
        $this->actingAs($customer)->post(route('customer.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);

        $payload = [
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::Efectivo->value,
            'idempotency_key' => $key,
        ];
        $this->post(route('customer.orders.store'), $payload)->assertRedirect();
        $firstOrderId = Order::query()->value('id');
        $this->post(route('customer.orders.store'), $payload)->assertRedirect();

        $this->assertSame($firstOrderId, Order::query()->value('id'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('order_status_histories', 1);
    }

    public function test_order_snapshots_survive_menu_and_address_edits_and_foreign_orders_return_not_found(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $anotherCustomer = User::factory()->create(['role' => UserRole::Cliente]);
        $address = Address::factory()->create([
            'user_id' => $customer->id,
            'label' => 'Casa original',
            'street' => 'Calle Antigua 1',
            'reference' => 'Casa blanca',
            'phone' => '0991111111',
        ]);
        $product = Product::factory()->for(Category::factory())->create(['name' => 'Seco', 'price' => '6.50']);
        $this->actingAs($customer)->post(route('customer.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->post(route('customer.orders.store'), [
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::Efectivo->value,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $product->update(['name' => 'Nuevo nombre', 'price' => '99.99']);
        $address->update(['label' => 'Casa nueva', 'street' => 'Calle Nueva 9']);

        $this->get(route('customer.orders.show', $order))->assertOk()
            ->assertSeeText('Seco')
            ->assertSeeText('$6.50')
            ->assertSeeText('Casa original')
            ->assertSeeText('Calle Antigua 1');
        $this->actingAs($anotherCustomer)->get(route('customer.orders.show', $order))->assertNotFound();
    }

    public function test_inactive_product_or_category_cannot_be_ordered_and_keeps_the_cart(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $category = Category::factory()->create();
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $product = Product::factory()->for($category)->create();

        $this->actingAs($customer)->post(route('customer.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);
        $category->update(['is_active' => false]);

        $this->post(route('customer.orders.store'), [
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::Efectivo->value,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, session('cart')[$product->id]);
    }

    public function test_inactive_product_cannot_be_ordered_even_if_it_was_already_in_the_cart(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $product = Product::factory()->for(Category::factory())->create();
        $this->actingAs($customer)->post(route('customer.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);
        $product->update(['is_active' => false]);

        $this->post(route('customer.orders.store'), [
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::Efectivo->value,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, session('cart')[$product->id]);
    }

    public function test_order_cannot_be_created_with_an_empty_cart(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $address = Address::factory()->create(['user_id' => $customer->id]);

        $this->actingAs($customer)->post(route('customer.orders.store'), [
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::Efectivo->value,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_cannot_order_using_another_customers_address(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $anotherCustomer = User::factory()->create(['role' => UserRole::Cliente]);
        $foreignAddress = Address::factory()->create(['user_id' => $anotherCustomer->id]);
        $product = Product::factory()->for(Category::factory())->create();
        $this->actingAs($customer)->post(route('customer.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->post(route('customer.orders.store'), [
            'address_id' => $foreignAddress->id,
            'payment_method' => PaymentMethod::Efectivo->value,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('address_id');

        $this->assertDatabaseCount('orders', 0);
    }
}
