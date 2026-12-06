<?php

namespace App\Services\Article;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ArticleAccess
{
    public function query(User $user): Builder
    {
        Gate::forUser($user)->authorize('viewAny', Post::class);

        return Post::query()->when(
            Gate::forUser($user)->denies('publish', Post::class),
            fn (Builder $query) => $query->where('author_id', $user->id),
        );
    }

    public function remoteUser(bool $editorial = true): User
    {
        $user = auth('api')->user();
        abort_unless($user instanceof User, 401);
        abort_unless($user->is_active, 403, 'Akun tidak aktif.');
        if ($editorial && ! $user->tokenCan('mcp:editorial')) {
            throw new HttpException(403, 'Editorial scope is required. Reconnect the MCP client to request mcp:editorial.');
        }
        if (! $editorial && ! $user->tokenCan('mcp:use') && ! $user->tokenCan('mcp:editorial')) {
            throw new HttpException(403, 'MCP read scope is required.');
        }
        if ($editorial) {
            Gate::forUser($user)->authorize('viewAny', Post::class);
        }

        return $user;
    }

    public function remoteQuery(): Builder
    {
        $user = $this->remoteUser(false);

        if ($user->tokenCan('mcp:editorial')) {
            return $this->query($user);
        }

        return Post::query()->where('status', 'published');
    }

    public function validateSave(User $user, array $data, ?Post $post = null): array
    {
        Gate::forUser($user)->authorize($post ? 'update' : 'create', $post ?? Post::class);

        if (in_array($data['status'] ?? null, ['published', 'scheduled'], true)) {
            Gate::forUser($user)->authorize('publish', Post::class);
        }

        if (Gate::forUser($user)->denies('publish', Post::class)) {
            $data['author_id'] = $user->id;
            $data['published_at'] = null;
        }

        return $data;
    }
}
