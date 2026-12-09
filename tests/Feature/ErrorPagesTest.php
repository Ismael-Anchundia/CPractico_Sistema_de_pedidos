<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_not_found_page_uses_domisabor_brand_and_clear_navigation(): void
    {
        $this->get('/pagina-que-no-existe')
            ->assertNotFound()
            ->assertSeeText('No encontramos esa página')
            ->assertSeeText('Volver al inicio')
            ->assertSeeText('Ver el menú');
    }

    public function test_forbidden_page_explains_access_denial_in_spanish(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Cliente]);

        $this->actingAs($customer)
            ->get(route('staff.orders.index'))
            ->assertForbidden()
            ->assertSeeText('No tienes permiso para entrar aquí')
            ->assertSeeText('consulta con el administrador del restaurante');
    }
}
