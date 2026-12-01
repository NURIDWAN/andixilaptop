<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Updates an existing Andixi Laptop blog article. MCP can only save draft, pending review, or private status; publishing and scheduling remain in the admin panel.')]
class UpdateArticle extends Tool
{
    public function handle(Request $request): Response
    {
        try {
            $validated = $request->validate([
                'id' => ['nullable', 'integer', 'min:1', 'required_without:slug'],
                'slug' => ['nullable', 'string', 'max:255', 'required_without:id'],
                'title' => ['sometimes', 'string', 'max:255'],
                'content' => ['sometimes', 'string'],
                'excerpt' => ['nullable', 'string', 'max:1000'],
                'new_slug' => ['nullable', 'string', 'max:255'],
                'status' => ['nullable', 'in:draft,pending_review,private'],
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

            $query = Post::query();
            $post = isset($validated['id'])
                ? $query->whereKey($validated['id'])->first()
                : $query->where('slug', $validated['slug'])->first();

            if (! $post) {
                return Response::text('Article not found.');
            }

            $user = auth('api')->user() ?? auth()->user();
            if (! $user instanceof User || Gate::forUser($user)->denies('update', $post)) {
                return Response::text('You are not authorized to update this article.');
            }

            $updates = array_intersect_key($validated, array_flip([
                'title', 'content', 'excerpt', 'seo_title', 'seo_description',
                'canonical_url', 'noindex', 'allow_comments', 'status',
            ]));

            if (array_key_exists('new_slug', $validated) && filled($validated['new_slug'])) {
                $updates['slug'] = $validated['new_slug'];
            }

            $post->update($updates);

            if (array_key_exists('category_ids', $validated)) {
                $post->categories()->sync($validated['category_ids']);
            }
            if (array_key_exists('tag_ids', $validated)) {
                $post->tags()->sync($validated['tag_ids']);
            }

            return Response::text(json_encode([
                'message' => 'Article updated.',
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'status' => $post->status->value,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable) {
            return Response::text('Unable to update article.');
        }
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Article database ID.'),
            'slug' => $schema->string()->description('Current article slug.'),
            'title' => $schema->string()->description('Optional new title.'),
            'content' => $schema->string()->description('Optional new article body.'),
            'excerpt' => $schema->string()->description('Optional new excerpt.'),
            'new_slug' => $schema->string()->description('Optional replacement slug.'),
            'status' => $schema->string()->description('Draft, pending_review, or private only.'),
            'seo_title' => $schema->string()->description('Optional SEO title.'),
            'seo_description' => $schema->string()->description('Optional SEO description.'),
            'canonical_url' => $schema->string()->description('Optional canonical URL.'),
            'noindex' => $schema->boolean()->description('Whether search engines should not index the article.'),
            'allow_comments' => $schema->boolean()->description('Whether comments are allowed.'),
            'category_ids' => $schema->array()->items($schema->integer())->description('Optional replacement category IDs. Read them first.'),
            'tag_ids' => $schema->array()->items($schema->integer())->description('Optional replacement tag IDs. Read them first.'),
        ];
    }
}
