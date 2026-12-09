<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [UserRole::Cliente, UserRole::Operador, UserRole::Administrador], true);
    }

    public function view(User $user, Order $order): bool
    {
        return match ($user->role) {
            UserRole::Cliente => $order->user_id === $user->id,
            UserRole::Operador, UserRole::Administrador => true,
            UserRole::Repartidor => $order->driver_id === $user->id,
        };
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Cliente;
    }

    public function update(User $user, Order $order): bool
    {
        return in_array($user->role, [UserRole::Operador, UserRole::Administrador], true)
            || ($user->role === UserRole::Repartidor && $order->driver_id !== null && $order->driver_id === $user->id);
    }

    public function viewAssigned(User $user): bool
    {
        return $user->role === UserRole::Repartidor;
    }

    public function assignDriver(User $user, Order $order): bool
    {
        return in_array($user->role, [UserRole::Operador, UserRole::Administrador], true)
            && $order->status === OrderStatus::Listo;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->role === UserRole::Cliente
            && $order->user_id === $user->id
            && $order->status === OrderStatus::Pendiente;
    }
}
