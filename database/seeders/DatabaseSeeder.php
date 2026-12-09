<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $demoUsers = [
            [UserRole::Administrador, 'Administradora DomiSabor', 'admin@domisabor.local'],
            [UserRole::Operador, 'Operador DomiSabor', 'operador@domisabor.local'],
            [UserRole::Repartidor, 'Repartidor DomiSabor', 'repartidor@domisabor.local'],
            [UserRole::Repartidor, 'Repartidora DomiSabor', 'repartidora@domisabor.local'],
            [UserRole::Cliente, 'Cliente DomiSabor', 'cliente@domisabor.local'],
        ];

        foreach ($demoUsers as [$role, $name, $email]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'email_verified_at' => now(),
                    'password' => Hash::make('DomiSabor2026!'),
                    'role' => $role,
                ],
            );
        }

        $this->call([CategorySeeder::class, ProductSeeder::class, DemoOrderSeeder::class]);
    }
}
