<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Cliente;
    }

    public function view(User $user, Order $order): bool
    {
        return $this->viewAny($user) && $order->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }
}
