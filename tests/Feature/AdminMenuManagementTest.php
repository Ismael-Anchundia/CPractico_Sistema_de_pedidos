<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminMenuManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_only_administrator_can_access_menu_crud(): void
    {
        foreach ([UserRole::Cliente, UserRole::Operador, UserRole::Repartidor] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('admin.products.index'))
                ->assertForbidden();
        }

        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->get(route('admin.products.index'))->assertOk();
        $this->actingAs(User::factory()->create(['role' => UserRole::Cliente]))
            ->post(route('admin.categories.store'), ['name' => 'Prueba', 'slug' => 'prueba', 'sort_order' => 0, 'is_active' => 1])
            ->assertForbidden();
    }

    public function test_administrator_can_create_and_deactivate_a_product(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $category = Category::factory()->create();
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Tigrillo',
            'description' => 'Verde con queso',
            'price' => '4.50',
            'is_active' => 1,
            'stock' => '',
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('name', 'Tigrillo')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => 'Tigrillo',
            'description' => 'Verde con queso',
            'price' => '4.50',
            'is_active' => 0,
            'stock' => '',
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false]);
        $this->get(route('menu.index'))->assertDontSeeText('Tigrillo');
    }

    public function test_product_deletion_is_not_routed_and_invalid_price_is_rejected(): void
    {
        $this->assertFalse(collect(Route::getRoutes()->getRoutes())
            ->contains(fn ($route) => $route->getName() === 'admin.products.destroy'));

        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $category = Category::factory()->create();
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Precio inválido',
            'price' => '4.567',
            'is_active' => 1,
            'stock' => '',
        ])->assertSessionHasErrors('price');
    }

    public function test_administrator_can_create_category_and_category_with_products_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Desayunos', 'slug' => 'desayunos', 'sort_order' => 5, 'is_active' => 1,
        ])->assertRedirect(route('admin.categories.index'));
        $category = Category::where('slug', 'desayunos')->firstOrFail();
        Product::factory()->for($category)->create();

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
