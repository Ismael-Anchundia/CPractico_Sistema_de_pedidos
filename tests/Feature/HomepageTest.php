<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_homepage_shows_domisabor_brand_featured_catalog_and_menu_link(): void
    {
        $category = Category::factory()->create(['name' => 'Platos fuertes', 'is_active' => true]);
        Product::factory()->for($category)->create([
            'name' => 'Seco de pollo',
            'description' => 'Receta tradicional',
            'price' => '7.25',
            'is_active' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Tu antojo favorito')
            ->assertSeeText('Ver menú')
            ->assertSeeText('Platos fuertes')
            ->assertSeeText('Seco de pollo')
            ->assertSeeText('$7.25')
            ->assertDontSeeText("Let's get started")
            ->assertDontSeeText('Deploy now')
            ->assertSee(route('menu.index'));
    }

    public function test_homepage_shows_navigation_for_visitors_and_account_link_for_users(): void
    {
        $this->get(route('home'))
            ->assertSeeText('Menú')
            ->assertSeeText('Iniciar sesión')
            ->assertSeeText('Registrarse');

        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSeeText('Mi cuenta')
            ->assertDontSeeText('Registrarse');
    }
}
