<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StockManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function ordersThatRestoreReservedStock(): array
    {
        return [
            'rejected by staff' => [OrderStatus::Pendiente, OrderStatus::Rechazado, UserRole::Operador, 'Producto no disponible'],
            'cancelled by staff' => [OrderStatus::Confirmado, OrderStatus::Cancelado, UserRole::Operador, 'Incidente de cocina'],
            'cancelled by owner' => [OrderStatus::Pendiente, OrderStatus::Cancelado, UserRole::Cliente, null],
        ];
    }

    public function test_checkout_deducts_tracked_stock_and_keeps_the_deduction_snapshot(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $product = Product::factory()->for(Category::factory())->create(['stock' => 3]);

        $response = $this->placeOrder($customer, $address, [$product->id => 2]);

        $response->assertRedirect();
        $orderItem = OrderItem::query()->sole();
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertTrue($orderItem->stock_deducted);
        $this->assertFalse($orderItem->stock_restored);
    }

    public function test_checkout_leaves_unlimited_stock_null(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $product = Product::factory()->for(Category::factory())->create(['stock' => null]);

        $this->placeOrder($customer, $address, [$product->id => 2])->assertRedirect();

        $orderItem = OrderItem::query()->sole();
        $this->assertNull($product->fresh()->stock);
        $this->assertFalse($orderItem->stock_deducted);
        $this->assertFalse($orderItem->stock_restored);
    }

    public function test_checkout_rejects_insufficient_stock_without_creating_order_or_clearing_cart(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $product = Product::factory()->for(Category::factory())->create(['name' => 'Empanada', 'stock' => 1]);

        $this->actingAs($customer)
            ->withSession(['cart' => [$product->id => 2]])
            ->post(route('customer.orders.store'), $this->checkoutPayload($address))
            ->assertSessionHasErrors(['cart' => 'Stock insuficiente para «Empanada»: quedan 1 y solicitaste 2.']);

        $this->assertSame(1, $product->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(2, session('cart')[$product->id]);
    }

    public function test_two_customers_cannot_both_confirm_the_last_unit(): void
    {
        $firstCustomer = User::factory()->create(['role' => UserRole::Cliente]);
        $secondCustomer = User::factory()->create(['role' => UserRole::Cliente]);
        $firstAddress = Address::factory()->create(['user_id' => $firstCustomer->id]);
        $secondAddress = Address::factory()->create(['user_id' => $secondCustomer->id]);
        $product = Product::factory()->for(Category::factory())->create(['stock' => 1]);

        $this->placeOrder($firstCustomer, $firstAddress, [$product->id => 1])->assertRedirect();

        $this->actingAs($secondCustomer)
            ->withSession(['cart' => [$product->id => 1]])
            ->post(route('customer.orders.store'), $this->checkoutPayload($secondAddress))
            ->assertSessionHasErrors('cart');

        $this->assertSame(0, $product->fresh()->stock);
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(1, session('cart')[$product->id]);
    }

    public function test_insufficient_stock_rolls_back_other_product_deductions_in_the_same_order(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $category = Category::factory()->create();
        $availableProduct = Product::factory()->for($category)->create(['stock' => 4]);
        $unavailableProduct = Product::factory()->for($category)->create(['stock' => 0]);

        $this->actingAs($customer)
            ->withSession(['cart' => [$availableProduct->id => 1, $unavailableProduct->id => 1]])
            ->post(route('customer.orders.store'), $this->checkoutPayload($address))
            ->assertSessionHasErrors('cart');

        $this->assertSame(4, $availableProduct->fresh()->stock);
        $this->assertSame(0, $unavailableProduct->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
    }

    #[DataProvider('ordersThatRestoreReservedStock')]
    public function test_rejecting_or_cancelling_restores_deducted_stock_once(
        OrderStatus $from,
        OrderStatus $to,
        UserRole $actorRole,
        ?string $note,
    ): void {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $actor = $actorRole === UserRole::Cliente
            ? $customer
            : User::factory()->create(['role' => $actorRole]);
        $product = Product::factory()->for(Category::factory())->create(['stock' => 1]);
        $order = Order::factory()->create(['user_id' => $customer->id, 'status' => $from]);
        $orderItem = OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'stock_deducted' => true,
            'stock_restored' => false,
        ]);

        $this->actingAs($actor);
        $response = $actorRole === UserRole::Cliente
            ? $this->post(route('customer.orders.cancel', $order))
            : $this->patch(route('staff.orders.update-status', $order), ['status' => $to->value, 'note' => $note]);
        $response->assertRedirect();

        $this->assertSame($to, $order->fresh()->status);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertTrue($orderItem->fresh()->stock_restored);

        $duplicateResponse = $actorRole === UserRole::Cliente
            ? $this->post(route('customer.orders.cancel', $order))
            : $this->patch(route('staff.orders.update-status', $order), ['status' => $to->value, 'note' => $note]);
        if ($actorRole === UserRole::Cliente) {
            $duplicateResponse->assertForbidden();
        } else {
            $duplicateResponse->assertSessionHasErrors('status');
        }

        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_legacy_order_without_a_recorded_stock_deduction_does_not_replenish(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operador]);
        $product = Product::factory()->for(Category::factory())->create(['stock' => 1]);
        $order = Order::factory()->create(['status' => OrderStatus::Pendiente]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'stock_deducted' => false,
            'stock_restored' => false,
        ]);

        $this->actingAs($operator)
            ->patch(route('staff.orders.update-status', $order), [
                'status' => OrderStatus::Rechazado->value,
                'note' => 'Pedido previo a la activación de inventario',
            ])
            ->assertRedirect();

        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_replaying_idempotency_key_does_not_deduct_stock_twice(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $address = Address::factory()->create(['user_id' => $customer->id]);
        $product = Product::factory()->for(Category::factory())->create(['stock' => 2]);
        $idempotencyKey = (string) Str::uuid();
        $this->actingAs($customer)->withSession(['cart' => [$product->id => 1]]);
        $payload = $this->checkoutPayload($address, $idempotencyKey);

        $this->post(route('customer.orders.store'), $payload)->assertRedirect();
        $this->post(route('customer.orders.store'), $payload)->assertRedirect();

        $this->assertSame(1, $product->fresh()->stock);
        $this->assertDatabaseCount('orders', 1);
    }

    /** @param array<int, int> $quantities */
    private function placeOrder(User $customer, Address $address, array $quantities): TestResponse
    {
        return $this->actingAs($customer)
            ->withSession(['cart' => $quantities])
            ->post(route('customer.orders.store'), $this->checkoutPayload($address));
    }

    /** @return array{address_id: int, payment_method: string, idempotency_key: string} */
    private function checkoutPayload(Address $address, ?string $idempotencyKey = null): array
    {
        return [
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::Efectivo->value,
            'idempotency_key' => $idempotencyKey ?? (string) Str::uuid(),
        ];
    }
}
