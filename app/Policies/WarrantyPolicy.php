<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Warranty;

class WarrantyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::Owner->value,
            UserRole::Admin->value,
            UserRole::WarehouseStaff->value,
        ]);
    }

    public function view(User $user, Warranty $warranty): bool
    {
        if ($this->viewAny($user)) {
            return true;
        }

        if ($warranty->user_id !== null && $warranty->user_id === $user->id) {
            return true;
        }

        if ($warranty->order && $warranty->order->user_id === $user->id) {
            return true;
        }

        return $warranty->serviceBooking && $warranty->serviceBooking->user_id === $user->id;
    }

    public function update(User $user, Warranty $warranty): bool
    {
        return $user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]);
    }
}
