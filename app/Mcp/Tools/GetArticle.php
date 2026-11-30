<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Post;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Gets one published Andixi Laptop blog article by ID or slug, including its public content and taxonomy. This tool is read-only.')]
class GetArticle extends Tool
{
    public function handle(Request $request): Response
    {
        try {
            $validated = $request->validate([
                'id' => ['nullable', 'integer', 'min:1', 'required_without:slug'],
                'slug' => ['nullable', 'string', 'max:255', 'required_without:id'],
            ]);

            $query = Post::query()
                ->with(['categories:id,name,slug', 'tags:id,name,slug'])
                ->where('status', 'published');

            $post = isset($validated['id'])
                ? $query->whereKey($validated['id'])->first()
                : $query->where('slug', $validated['slug'])->first();

            if (! $post) {
                return Response::text('Article not found.');
            }

            return Response::text(json_encode([
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'excerpt' => $post->excerpt,
                'content' => $post->content,
                'published_at' => $post->published_at?->toIso8601String(),
                'reading_time_minutes' => $post->reading_time_minutes,
                'seo_title' => $post->seo_title,
                'seo_description' => $post->seo_description,
                'categories' => $post->categories->map(fn ($category): array => ['id' => $category->id, 'name' => $category->name, 'slug' => $category->slug])->values()->all(),
                'tags' => $post->tags->map(fn ($tag): array => ['id' => $tag->id, 'name' => $tag->name, 'slug' => $tag->slug])->values()->all(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable) {
            return Response::text('Unable to retrieve the article.');
        }
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Optional published article database ID.'),
            'slug' => $schema->string()->description('Optional published article slug.'),
        ];
    }
}
