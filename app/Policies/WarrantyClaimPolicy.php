<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WarrantyClaim;

class WarrantyClaimPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::Owner->value,
            UserRole::Admin->value,
            UserRole::WarehouseStaff->value,
        ]);
    }

    public function view(User $user, WarrantyClaim $claim): bool
    {
        return $this->viewAny($user) || ($claim->user_id !== null && $claim->user_id === $user->id);
    }

    public function update(User $user, WarrantyClaim $claim): bool
    {
        return $this->viewAny($user);
    }
}
