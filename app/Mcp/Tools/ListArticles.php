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

#[Description('Lists published Andixi Laptop blog articles with optional search and a bounded result limit. This tool is read-only.')]
class ListArticles extends Tool
{
    public function handle(Request $request): Response
    {
        try {
            $validated = $request->validate([
                'search' => ['nullable', 'string', 'max:100'],
                'limit' => ['nullable', 'integer', 'min:1', 'max:25'],
            ]);

            $query = Post::query()
                ->where('status', 'published')
                ->latest('published_at')
                ->limit((int) ($validated['limit'] ?? 10));

            if (filled($validated['search'] ?? null)) {
                $search = trim((string) $validated['search']);
                $query->where(fn ($builder) => $builder
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%"));
            }

            $articles = $query->get(['id', 'title', 'slug', 'excerpt', 'published_at', 'reading_time_minutes']);

            return Response::text(json_encode($articles->map(fn (Post $post): array => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'excerpt' => $post->excerpt,
                'published_at' => $post->published_at?->toIso8601String(),
                'reading_time_minutes' => $post->reading_time_minutes,
            ])->values()->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable) {
            return Response::text('Unable to list articles.');
        }
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Optional text to search in the title or excerpt.'),
            'limit' => $schema->integer()->description('Maximum number of articles to return, from 1 to 25.'),
        ];
    }
}
