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
        return $user->is_active && $user->hasAnyRole([
            UserRole::Owner->value,
            UserRole::Admin->value,
            UserRole::Editor->value,
            UserRole::ContentStaff->value,
        ]);
    }

    public function view(User $user, Post $post): bool
    {
        return $this->viewAny($user)
            && ($this->publish($user) || $post->author_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Post $post): bool
    {
        return $this->publish($user) || ($this->view($user, $post)
            && ! in_array($post->status, [PostStatus::Published, PostStatus::Scheduled], true));
    }

    public function publish(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole([
            UserRole::Owner->value, UserRole::Admin->value, UserRole::Editor->value,
        ]);
    }

    public function restore(User $user, Post $post): bool
    {
        return $this->view($user, $post);
    }

    public function delete(User $user, Post $post): bool
    {
        return $this->update($user, $post);
    }
}
