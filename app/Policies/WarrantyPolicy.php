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
        return $this->viewAny($user) || ($warranty->user_id !== null && $warranty->user_id === $user->id);
    }

    public function update(User $user, Warranty $warranty): bool
    {
        return $user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]);
    }
}
