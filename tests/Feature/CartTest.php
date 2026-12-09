<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_customer_can_add_update_remove_and_clear_cart_items(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $product = Product::factory()->for(Category::factory())->create(['price' => '3.25']);

        $this->actingAs($customer)
            ->post(route('customer.cart.items.store'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect(route('customer.cart.index'));

        $this->get(route('customer.cart.index'))->assertOk()->assertSeeText('$6.50');

        $this->patch(route('customer.cart.items.update', $product->id), ['quantity' => 3])
            ->assertRedirect(route('customer.cart.index'));
        $this->get(route('customer.cart.index'))->assertSeeText('$9.75');

        $this->delete(route('customer.cart.items.destroy', $product->id))
            ->assertRedirect(route('customer.cart.index'));
        $this->get(route('customer.cart.index'))->assertSeeText('Tu carrito está vacío');

        $this->post(route('customer.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->delete(route('customer.cart.clear'))->assertRedirect(route('customer.cart.index'));
        $this->get(route('customer.cart.index'))->assertSeeText('Tu carrito está vacío');
    }

    public function test_guest_and_non_customer_cannot_manage_the_cart(): void
    {
        $this->get(route('customer.cart.index'))->assertRedirectToRoute('login');

        $staff = User::factory()->create(['role' => UserRole::Operador]);
        $this->actingAs($staff)->get(route('customer.cart.index'))->assertForbidden();
    }

    public function test_cart_rejects_inactive_products_and_quantities_above_twenty_per_line(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();
        $this->actingAs($customer);

        $this->post(route('customer.cart.items.store'), ['product_id' => $product->id, 'quantity' => 20])
            ->assertRedirect(route('customer.cart.index'));

        $this->post(route('customer.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertSessionHasErrors('quantity');
        $this->assertSame(20, session('cart')[$product->id]);

        $product->update(['is_active' => false]);
        $this->post(route('customer.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertNotFound();
    }

    public function test_unavailable_products_are_shown_and_prevent_checkout(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);
        $product = Product::factory()->for(Category::factory())->create();
        $this->actingAs($customer)->post(route('customer.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);
        $product->category->update(['is_active' => false]);

        $this->get(route('customer.cart.index'))->assertOk()->assertSeeText('No disponible')->assertDontSee('Continuar al pedido');
        $this->get(route('customer.orders.checkout'))->assertRedirect(route('customer.cart.index'));
    }
}
