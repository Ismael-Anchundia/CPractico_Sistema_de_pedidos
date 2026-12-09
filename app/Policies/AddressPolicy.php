<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\User;

class AddressPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Cliente;
    }

    public function view(User $user, Address $address): bool
    {
        return $this->viewAny($user) && $address->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Address $address): bool
    {
        return $this->view($user, $address);
    }

    public function delete(User $user, Address $address): bool
    {
        return $this->view($user, $address);
    }
}
