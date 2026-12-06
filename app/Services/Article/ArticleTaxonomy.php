<?php

namespace App\Services\Article;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ArticleTaxonomy
{
    public function save(User $user, array $data): array
    {
        Gate::forUser($user)->authorize('publish', Post::class);

        return DB::transaction(function () use ($data): array {
            $category = $data['type'] === 'category';
            $model = $category ? new PostCategory : new PostTag;
            // Serialize tree edits so simultaneous parent changes cannot form a cycle.
            if ($category) {
                PostCategory::query()->orderBy('id')->lockForUpdate()->get(['id']);
            }
            if (isset($data['id'])) {
                $model = $model->newQuery()->whereKey($data['id'])->lockForUpdate()->firstOrFail();
            }
            $values = Arr::only($data, $category
                ? ['name', 'slug', 'parent_id', 'description', 'seo_title', 'seo_description']
                : ['name', 'slug']);
            if (! $model->exists) {
                $values['slug'] = filled($values['slug'] ?? null) ? $values['slug'] : Str::slug($values['name'] ?? '');
            }
            Validator::make($values, [
                'name' => [$model->exists ? 'sometimes' : 'required', 'required', 'string', 'max:255'],
                'slug' => [$model->exists ? 'sometimes' : 'required', 'required', 'string', 'max:255', Rule::unique($model->getTable())->ignore($model->id)],
            ])->validate();
            if ($category && isset($values['parent_id'])) {
                $parent = PostCategory::findOrFail($values['parent_id']);
                while ($parent) {
                    if ($model->exists && $parent->id === $model->id) {
                        throw ValidationException::withMessages(['parent_id' => 'Kategori induk tidak boleh membentuk siklus.']);
                    }
                    $parent = $parent->parent;
                }
            }
            $model->fill($values)->save();

            return ['type' => $data['type'], ...$model->only(['id', 'name', 'slug']), 'parent_id' => $category ? $model->parent_id : null];
        });
    }

    public function delete(User $user, string $type, int $id): array
    {
        Gate::forUser($user)->authorize('publish', Post::class);

        return DB::transaction(function () use ($type, $id): array {
            $model = $type === 'category' ? new PostCategory : new PostTag;
            if ($type === 'category') {
                PostCategory::query()->orderBy('id')->lockForUpdate()->get(['id']);
            }
            $record = $model->newQuery()->whereKey($id)->lockForUpdate()->first();
            if (! $record) {
                throw (new ModelNotFoundException)->setModel($model::class, [$id]);
            }

            $record->posts()->detach();
            $record->delete();

            return ['type' => $type, 'id' => $id, 'deleted' => true];
        });
    }
}
