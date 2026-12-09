<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pendiente = 'pendiente';
    case Confirmado = 'confirmado';
    case EnPreparacion = 'en_preparacion';
    case Listo = 'listo';
    case EnCamino = 'en_camino';
    case Entregado = 'entregado';
    case Rechazado = 'rechazado';
    case Cancelado = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Confirmado => 'Confirmado',
            self::EnPreparacion => 'En preparación',
            self::Listo => 'Listo',
            self::EnCamino => 'En camino',
            self::Entregado => 'Entregado',
            self::Rechazado => 'Rechazado',
            self::Cancelado => 'Cancelado',
        };
    }
}
