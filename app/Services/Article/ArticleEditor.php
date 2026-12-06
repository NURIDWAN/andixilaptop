<?php

namespace App\Services\Article;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ArticleEditor
{
    public function __construct(private readonly ArticleAccess $access) {}

    public function create(User $user, array $data): Post
    {
        return DB::transaction(function () use ($user, $data): Post {
            Gate::forUser($user)->authorize('create', Post::class);
            $data['noindex'] = $data['noindex'] ?? false;
            $data['allow_comments'] = $data['allow_comments'] ?? false;
            $data['author_id'] = $user->id;
            $data['status'] = PostStatus::Draft->value;
            $data['published_at'] = null;
            if (Gate::forUser($user)->denies('publish', Post::class)) {
                $data['is_sticky'] = false;
            }
            $data['slug'] = filled($data['slug'] ?? null) ? $data['slug'] : Str::slug($data['title']);
            $this->validateSlug($data['slug']);
            $post = Post::create(Arr::except($data, ['category_ids', 'tag_ids', 'product_ids']));
            $this->syncRelations($post, $data);

            return $post;
        });
    }

    public function update(User $user, array $identifier, array $data): Post
    {
        return DB::transaction(function () use ($user, $identifier, $data): Post {
            $post = $this->find($user, $identifier, lock: true);
            Gate::forUser($user)->authorize('update', $post);
            if (isset($data['status']) && $data['status'] !== $post->status->value) {
                if (in_array($post->status, [PostStatus::Published, PostStatus::Scheduled], true)) {
                    throw ValidationException::withMessages(['status' => 'Gunakan change_article_status untuk mengubah visibilitas atau membatalkan jadwal.']);
                }
                $data['published_at'] = null;
            }
            if (filled($data['new_slug'] ?? null)) {
                $this->validateSlug($data['new_slug'], $post->id);
                $data['slug'] = $data['new_slug'];
            }
            foreach (['noindex', 'allow_comments'] as $field) {
                if (array_key_exists($field, $data)) {
                    $data[$field] = $data[$field] ?? false;
                }
            }
            if (Gate::forUser($user)->denies('publish', Post::class)) {
                $data['is_sticky'] = false;
            }

            $relationChanges = false;
            foreach (['category_ids' => 'categories', 'tag_ids' => 'tags', 'product_ids' => 'products'] as $key => $relation) {
                if (! array_key_exists($key, $data)) {
                    continue;
                }

                $current = $post->{$relation}()->pluck($post->{$relation}()->getRelated()->getKeyName())->map(fn ($id): int => (int) $id)->sort()->values()->all();
                $requested = collect($data[$key] ?? [])->map(fn ($id): int => (int) $id)->sort()->values()->all();
                $relationChanges = $relationChanges || $current !== $requested;
            }

            $post->fill(Arr::except($data, ['new_slug', 'category_ids', 'tag_ids', 'product_ids']));
            if ($post->isDirty()) {
                $post->save();
            }

            if ($relationChanges) {
                $this->syncRelations($post, $data);
            }

            if (! $post->wasChanged() && ! $relationChanges) {
                throw ValidationException::withMessages(['article' => 'Setidaknya satu perubahan harus diberikan.']);
            }

            return $post;
        });
    }

    public function find(User $user, array $identifier, bool $trashed = false, bool $lock = false): Post
    {
        $query = $this->access->query($user)->when($trashed, fn ($query) => $query->withTrashed());
        if (isset($identifier['id'])) {
            $query->whereKey($identifier['id']);
        } else {
            $query->where('slug', $identifier['slug']);
        }

        return $query->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
    }

    public function transition(User $user, array $identifier, string $action, ?string $date = null): Post
    {
        return DB::transaction(function () use ($user, $identifier, $action, $date): Post {
            $post = $this->find($user, $identifier, trashed: in_array($action, ['trash', 'restore'], true), lock: true);
            Gate::forUser($user)->authorize($action === 'restore' ? 'restore' : 'update', $post);

            switch ($action) {
                case 'publish':
                    Gate::forUser($user)->authorize('publish', $post);
                    if ($post->status !== PostStatus::Published) {
                        $post->fill(['status' => PostStatus::Published, 'published_at' => now()])->save();
                    }
                    break;
                case 'schedule':
                    Gate::forUser($user)->authorize('publish', $post);
                    if (! is_string($date) || ! preg_match('/(Z|[+-]\d{2}:\d{2})$/', $date)) {
                        throw ValidationException::withMessages(['published_at' => 'Gunakan waktu ISO 8601 dengan zona waktu.']);
                    }
                    $publishedAt = CarbonImmutable::parse($date)->setTimezone(config('app.timezone'));
                    if (! $publishedAt->isFuture()) {
                        throw ValidationException::withMessages(['published_at' => 'Jadwal terbit harus di masa depan.']);
                    }
                    $post->fill(['status' => PostStatus::Scheduled, 'published_at' => $publishedAt])->save();
                    break;
                case 'trash':
                    Gate::forUser($user)->authorize('delete', $post);
                    if (! $post->trashed()) {
                        $post->delete();
                    }
                    break;
                case 'restore':
                    if ($post->trashed()) {
                        $post->fill(['status' => PostStatus::Draft, 'published_at' => null]);
                        $post->restore();
                    }
                    break;
                default:
                    $status = PostStatus::tryFrom($action);
                    if (! in_array($status, [PostStatus::Draft, PostStatus::PendingReview, PostStatus::Private], true)) {
                        throw ValidationException::withMessages(['action' => 'Perubahan status tidak valid.']);
                    }
                    $post->fill(['status' => $status, 'published_at' => null])->save();
            }

            return $post;
        });
    }

    public function restoreRevision(User $user, int $id, int $revisionId): Post
    {
        return DB::transaction(function () use ($user, $id, $revisionId): Post {
            $post = $this->find($user, ['id' => $id], lock: true);
            Gate::forUser($user)->authorize('update', $post);
            $revision = $post->revisions()->whereKey($revisionId)->firstOrFail();
            $post->fill($revision->only(['title', 'excerpt', 'content']))->save();

            return $post;
        });
    }

    public function bulk(User $user, array $ids, string $action, array $categories = []): array
    {
        return DB::transaction(function () use ($user, $ids, $action, $categories): array {
            sort($ids);
            $posts = $this->access->query($user)->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            if ($posts->count() !== count($ids)) {
                throw ValidationException::withMessages(['ids' => 'Salah satu artikel tidak ditemukan atau tidak dapat diakses.']);
            }
            foreach ($posts as $post) {
                Gate::forUser($user)->authorize('update', $post);
            }

            return $posts->map(function (Post $post) use ($user, $action, $categories): array {
                if ($action === 'categories') {
                    $post->categories()->sync($categories);
                } else {
                    $post = $this->transition($user, ['id' => $post->id], $action);
                }

                return $this->summary($post);
            })->all();
        });
    }

    public function publishDue(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $post = Post::query()->whereKey($id)->lockForUpdate()->first();
            if (! $post || $post->status !== PostStatus::Scheduled || ! $post->published_at?->isPast()) {
                return false;
            }
            $post->status = PostStatus::Published;
            $post->save();

            return true;
        });
    }

    public function summary(Post $post): array
    {
        return [
            'id' => $post->id, 'title' => $post->title, 'slug' => $post->slug,
            'status' => $post->status->value, 'published_at' => $post->published_at?->toIso8601String(),
            'deleted_at' => $post->deleted_at?->toIso8601String(),
        ];
    }

    private function validateSlug(string $slug, ?int $id = null): void
    {
        if (blank($slug) || Post::withTrashed()->where('slug', $slug)->when($id, fn ($query) => $query->whereKeyNot($id))->exists()) {
            throw ValidationException::withMessages(['slug' => 'Permalink harus terisi dan belum digunakan.']);
        }
    }

    private function syncRelations(Post $post, array $data): void
    {
        foreach (['category_ids' => 'categories', 'tag_ids' => 'tags', 'product_ids' => 'products'] as $key => $relation) {
            if (array_key_exists($key, $data)) {
                $post->{$relation}()->sync($data[$key] ?? []);
            }
        }
    }
}
