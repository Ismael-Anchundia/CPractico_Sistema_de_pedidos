<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RegisteredUserControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_registration_creates_a_client_even_when_a_role_is_submitted(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Isabel Cliente',
            'email' => 'isabel@example.com',
            'password' => 'Domisabor123!',
            'password_confirmation' => 'Domisabor123!',
            'role' => UserRole::Administrador->value,
        ]);

        $response->assertRedirectToRoute('customer.dashboard');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'isabel@example.com')->firstOrFail();

        $this->assertModelExists($user);
        $this->assertSame(UserRole::Cliente, $user->role);
    }
}
