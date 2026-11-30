<?php

namespace App\Policies;

use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::Owner->value,
            UserRole::Admin->value,
            UserRole::ContentStaff->value,
        ]);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Post $post): bool
    {
        if ($user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value])) {
            return true;
        }

        return $user->hasRole(UserRole::ContentStaff->value) && $post->author_id === $user->id;
    }

    public function publish(User $user): bool
    {
        return $user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]);
    }

    public function delete(User $user, Post $post): bool
    {
        if ($user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value])) {
            return true;
        }

        return $user->hasRole(UserRole::ContentStaff->value)
            && $post->author_id === $user->id
            && $post->status !== PostStatus::Published;
    }
}
