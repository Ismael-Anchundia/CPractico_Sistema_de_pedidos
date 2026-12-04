<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticatedSessionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function roleDashboardRoutes(): array
    {
        return [
            'cliente' => [UserRole::Cliente, 'customer.dashboard'],
            'operador' => [UserRole::Operador, 'staff.dashboard'],
            'repartidor' => [UserRole::Repartidor, 'driver.dashboard'],
            'administrador' => [UserRole::Administrador, 'admin.dashboard'],
        ];
    }

    #[DataProvider('roleDashboardRoutes')]
    public function test_login_redirects_each_role_to_its_dashboard(UserRole $role, string $routeName): void
    {
        $user = User::factory()->create(['role' => $role]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirectToRoute($routeName);
        $this->assertAuthenticatedAs($user);
    }
}
