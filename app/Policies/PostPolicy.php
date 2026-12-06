<?php

namespace App\Policies;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->checkPermissionTo('manage_content', 'web')
            || $user->checkPermissionTo('publish_posts', 'web'));
    }

    public function view(User $user, Post $post): bool
    {
        return $this->viewAny($user)
            && ($this->publish($user) || $post->author_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->checkPermissionTo('manage_content', 'web');
    }

    public function update(User $user, Post $post): bool
    {
        return $this->publish($user) || ($this->view($user, $post)
            && ! in_array($post->status, [PostStatus::Published, PostStatus::Scheduled], true));
    }

    public function publish(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('publish_posts', 'web');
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
