<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_public_menu_lists_only_active_products_in_active_categories_with_two_decimal_prices(): void
    {
        $visibleCategory = Category::factory()->create(['name' => 'Platos', 'is_active' => true]);
        $visibleProduct = Product::factory()->for($visibleCategory)->create(['name' => 'Arroz especial', 'price' => '7.5', 'is_active' => true]);
        Product::factory()->for($visibleCategory)->create(['name' => 'Producto desactivado', 'is_active' => false]);
        $hiddenCategory = Category::factory()->create(['is_active' => false]);
        Product::factory()->for($hiddenCategory)->create(['name' => 'Categoría oculta', 'is_active' => true]);

        $this->get(route('menu.index'))
            ->assertOk()
            ->assertSeeText('Arroz especial')
            ->assertSeeText('Platos')
            ->assertSee('$7.50')
            ->assertDontSeeText('Producto desactivado')
            ->assertDontSeeText('Categoría oculta');
    }

    public function test_public_menu_searches_by_product_name(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create(['name' => 'Ceviche de camarón']);
        Product::factory()->for($category)->create(['name' => 'Jugo de mora']);

        $this->get(route('menu.index', ['buscar' => 'ceviche']))
            ->assertOk()
            ->assertSeeText('Ceviche de camarón')
            ->assertDontSeeText('Jugo de mora');
    }

    public function test_menu_is_available_to_guests(): void
    {
        $this->get(route('menu.index'))->assertOk();
    }
}
