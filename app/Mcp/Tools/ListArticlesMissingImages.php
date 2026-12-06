<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Post;
use App\Models\User;
use App\Services\Article\ArticleAccess;
use App\Services\Article\ArticleEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('list_articles_missing_images')]
#[Description('Lists articles that do not have a featured image, including drafts and published articles.')]
class ListArticlesMissingImages extends ArticleTool
{
    protected function rules(): array
    {
        return [
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'status' => ['nullable', 'in:draft,pending_review,scheduled,published,private'],
        ];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        $query = app(ArticleAccess::class)->query($user)
            ->whereDoesntHave('media', fn ($query) => $query->where('collection_name', 'featured_image'))
            ->when($data['status'] ?? null, fn ($query, string $status) => $query->where('status', $status));
        $total = (clone $query)->count();
        $posts = $query->latest('updated_at')
            ->limit((int) ($data['limit'] ?? 25))
            ->get(['id', 'title', 'slug', 'status', 'updated_at']);

        $articles = $posts->map(fn (Post $post): array => [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'status' => $post->status->value,
            'updated_at' => $post->updated_at?->toIso8601String(),
        ])->values()->all();

        return ['articles' => $articles, 'total' => $total];
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'limit' => $schema->integer()->description('Maximum number of articles, from 1 to 50.'),
            'status' => $schema->string()->description('Optional status filter.'),
        ];
    }
}
