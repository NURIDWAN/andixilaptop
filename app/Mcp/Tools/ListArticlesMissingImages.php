<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Post;
use App\Services\Article\ArticleAccess;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Lists articles that do not have a featured image, including drafts and published articles.')]
class ListArticlesMissingImages extends Tool
{
    public function handle(Request $request): Response
    {
        try {
            $validated = $request->validate([
                'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
                'status' => ['nullable', 'in:draft,pending_review,scheduled,published,private'],
            ]);

            $posts = app(ArticleAccess::class)->query(app(ArticleAccess::class)->remoteUser())
                ->whereDoesntHave('media', fn ($query) => $query->where('collection_name', 'featured_image'))
                ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->latest('updated_at')
                ->limit((int) ($validated['limit'] ?? 25))
                ->get(['id', 'title', 'slug', 'status', 'updated_at']);

            return Response::text(json_encode($posts->map(fn (Post $post): array => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'status' => $post->status->value,
                'updated_at' => $post->updated_at?->toIso8601String(),
            ])->values()->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable) {
            return Response::text('Unable to list articles missing featured images.');
        }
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
