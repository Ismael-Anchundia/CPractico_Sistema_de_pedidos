<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_dashboard_counts_orders_by_status_and_counts_only_todays_deliveries_as_sales(): void
    {
        $this->freezeTime();
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);
        Order::factory()->create([
            'status' => OrderStatus::Entregado,
            'total' => '12.50',
            'updated_at' => now(),
        ]);
        Order::factory()->create([
            'status' => OrderStatus::Entregado,
            'total' => '75.00',
            'updated_at' => now()->subDay(),
        ]);
        Order::factory()->create([
            'status' => OrderStatus::EnPreparacion,
            'total' => '40.00',
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($administrator)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Pedidos por estado')
            ->assertSee('Entregado')
            ->assertSee('$12.50')
            ->assertDontSee('$87.50');
    }

    public function test_non_administrator_cannot_open_admin_dashboard(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operador]);

        $this->actingAs($operator)->get(route('admin.dashboard'))->assertForbidden();
    }
}
