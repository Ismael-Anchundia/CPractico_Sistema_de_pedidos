<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EnsureUserHasRoleTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function roleDashboardRoutes(): array
    {
        return [
            'cliente' => [UserRole::Cliente, 'customer.dashboard', 'Cliente'],
            'operador' => [UserRole::Operador, 'staff.dashboard', 'Panel de cocina'],
            'repartidor' => [UserRole::Repartidor, 'driver.dashboard', 'Panel del repartidor'],
            'administrador' => [UserRole::Administrador, 'admin.dashboard', 'Panel de administración'],
        ];
    }

    #[DataProvider('roleDashboardRoutes')]
    public function test_each_role_can_open_its_dashboard(UserRole $role, string $routeName, string $heading): void
    {
        $user = User::factory()->create(['role' => $role]);

        $response = $this->actingAs($user)->get(route($routeName));

        $response->assertOk()->assertSeeText($heading);
    }

    public static function forbiddenRoleDashboardRoutes(): array
    {
        return [
            'cliente is denied the staff panel' => [UserRole::Cliente, 'staff.dashboard'],
            'repartidor is denied the staff panel' => [UserRole::Repartidor, 'staff.dashboard'],
            'cliente is denied the administrator panel' => [UserRole::Cliente, 'admin.dashboard'],
            'operador is denied the administrator panel' => [UserRole::Operador, 'admin.dashboard'],
            'repartidor is denied the administrator panel' => [UserRole::Repartidor, 'admin.dashboard'],
            'cliente is denied the driver panel' => [UserRole::Cliente, 'driver.dashboard'],
            'operador is denied the driver panel' => [UserRole::Operador, 'driver.dashboard'],
            'administrador is denied the driver panel' => [UserRole::Administrador, 'driver.dashboard'],
        ];
    }

    #[DataProvider('forbiddenRoleDashboardRoutes')]
    public function test_forbids_roles_without_access_to_a_dashboard(UserRole $role, string $routeName): void
    {
        $user = User::factory()->create(['role' => $role]);

        $response = $this->actingAs($user)->get(route($routeName));

        $response->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_from_a_protected_dashboard(): void
    {
        $response = $this->get(route('staff.dashboard'));

        $response->assertRedirectToRoute('login');
    }
}
