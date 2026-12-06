<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\PostTag;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PostTagPolicy
{
    public function viewAny(User $user): bool
    {
        return Gate::forUser($user)->allows('viewAny', Post::class);
    }

    public function view(User $user, PostTag $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return Gate::forUser($user)->allows('publish', Post::class);
    }

    public function update(User $user, PostTag $record): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, PostTag $record): bool
    {
        return $this->create($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->create($user);
    }
}
