<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::Owner->value,
            UserRole::Admin->value,
            UserRole::WarehouseStaff->value,
        ]);
    }

    public function view(User $user, Order $order): bool
    {
        return $this->viewAny($user) || ($order->user_id !== null && $order->user_id === $user->id);
    }

    public function update(User $user, Order $order): bool
    {
        return $this->viewAny($user);
    }
}
