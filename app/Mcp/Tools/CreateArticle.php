<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Creates a new Andixi Laptop blog article as a draft. It never publishes or schedules an article.')]
class CreateArticle extends Tool
{
    public function handle(Request $request): Response
    {
        try {
            $validated = $request->validate([
                'title' => ['required', 'string', 'max:255'],
                'content' => ['required', 'string'],
                'slug' => ['nullable', 'string', 'max:255'],
                'excerpt' => ['nullable', 'string', 'max:1000'],
                'seo_title' => ['nullable', 'string', 'max:255'],
                'seo_description' => ['nullable', 'string', 'max:500'],
                'canonical_url' => ['nullable', 'url', 'max:2048'],
                'noindex' => ['nullable', 'boolean'],
                'allow_comments' => ['nullable', 'boolean'],
                'category_ids' => ['nullable', 'array'],
                'category_ids.*' => ['integer', 'distinct', 'exists:post_categories,id'],
                'tag_ids' => ['nullable', 'array'],
                'tag_ids.*' => ['integer', 'distinct', 'exists:post_tags,id'],
            ]);

            $user = auth('api')->user() ?? auth()->user();
            if (! $user instanceof User || Gate::forUser($user)->denies('create', Post::class)) {
                return Response::text('You are not authorized to create articles.');
            }

            $post = Post::create([
                'author_id' => $user->getAuthIdentifier(),
                'title' => $validated['title'],
                'slug' => filled($validated['slug'] ?? null) ? $validated['slug'] : Str::slug($validated['title']),
                'content' => $validated['content'],
                'excerpt' => $validated['excerpt'] ?? null,
                'status' => 'draft',
                'seo_title' => $validated['seo_title'] ?? null,
                'seo_description' => $validated['seo_description'] ?? null,
                'canonical_url' => $validated['canonical_url'] ?? null,
                'noindex' => $validated['noindex'] ?? false,
                'allow_comments' => $validated['allow_comments'] ?? false,
                'published_at' => null,
            ]);

            if (array_key_exists('category_ids', $validated)) {
                $post->categories()->sync($validated['category_ids']);
            }
            if (array_key_exists('tag_ids', $validated)) {
                $post->tags()->sync($validated['tag_ids']);
            }

            return Response::text(json_encode([
                'message' => 'Article draft created.',
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'status' => $post->status->value,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable) {
            return Response::text('Unable to create article draft.');
        }
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('Article title.'),
            'content' => $schema->string()->description('Article body content.'),
            'slug' => $schema->string()->description('Optional URL slug.'),
            'excerpt' => $schema->string()->description('Optional article excerpt.'),
            'seo_title' => $schema->string()->description('Optional SEO title.'),
            'seo_description' => $schema->string()->description('Optional SEO description.'),
            'canonical_url' => $schema->string()->description('Optional canonical URL.'),
            'noindex' => $schema->boolean()->description('Whether search engines should not index this draft.'),
            'allow_comments' => $schema->boolean()->description('Whether comments are allowed.'),
            'category_ids' => $schema->array()->items($schema->integer())->description('Optional category IDs. Read them with list_article_categories first.'),
            'tag_ids' => $schema->array()->items($schema->integer())->description('Optional tag IDs. Read them with list_article_tags first.'),
        ];
    }
}
