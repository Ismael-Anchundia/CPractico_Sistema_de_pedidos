<?php

namespace App\Enums;

enum UserRole: string
{
    case Cliente = 'cliente';
    case Operador = 'operador';
    case Repartidor = 'repartidor';
    case Administrador = 'administrador';

    public function dashboardRouteName(): string
    {
        return match ($this) {
            self::Cliente => 'customer.dashboard',
            self::Operador => 'staff.dashboard',
            self::Repartidor => 'driver.dashboard',
            self::Administrador => 'admin.dashboard',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Cliente => 'Cliente',
            self::Operador => 'Operador',
            self::Repartidor => 'Repartidor',
            self::Administrador => 'Administrador',
        };
    }
}
