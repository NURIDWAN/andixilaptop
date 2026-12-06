<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Services\Article\ArticleAccess;
use App\Services\Article\ArticleMedia;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

#[Name('get_article')]
#[Description('Gets an accessible article by ID or slug. Editorial scope includes drafts, private articles and optional trash.')]
class GetArticle extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        try {
            $validated = $request->validate([
                'trashed' => ['sometimes', 'boolean'],
                'id' => ['nullable', 'integer', 'min:1', 'required_without:slug'],
                'slug' => ['nullable', 'string', 'max:255', 'required_without:id'],
            ]);

            if ($validated['trashed'] ?? false) {
                app(ArticleAccess::class)->remoteUser();
            }

            $query = app(ArticleAccess::class)->remoteQuery()
                ->with(['categories:id,name,slug', 'tags:id,name,slug', 'products:id,name,slug', 'media'])
                ->when($validated['trashed'] ?? false, fn ($query) => $query->onlyTrashed());

            $post = isset($validated['id'])
                ? $query->whereKey($validated['id'])->first()
                : $query->where('slug', $validated['slug'])->first();

            if (! $post) {
                return ArticleTool::failure('NOT_FOUND', 'Artikel tidak ditemukan.');
            }

            return Response::structured([
                'id' => $post->id,
                'status' => $post->status->value,
                'deleted_at' => $post->deleted_at?->toIso8601String(),
                'is_sticky' => $post->is_sticky,
                'canonical_url' => $post->canonical_url,
                'noindex' => $post->noindex,
                'allow_comments' => $post->allow_comments,
                'product_ids' => $post->products->modelKeys(),
                'featured_image_url' => $post->getFirstMediaUrl('featured_image') ?: null,
                'media' => $post->media
                    ->whereIn('collection_name', ['featured_image', 'gallery', 'open_graph'])
                    ->map(fn ($media): array => app(ArticleMedia::class)->summary($media))
                    ->values()->all(),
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
            ]);
        } catch (ValidationException $exception) {
            return ArticleTool::failure('INVALID_ARGUMENT', 'Periksa kembali isian.', ['errors' => $exception->errors()]);
        } catch (AuthorizationException $exception) {
            return ArticleTool::failure('FORBIDDEN', 'Akun tidak memiliki permission untuk membaca artikel ini.', [], $exception);
        } catch (HttpExceptionInterface $exception) {
            $scopeRequired = str_contains(mb_strtolower($exception->getMessage()), 'scope');

            return ArticleTool::failure(
                $scopeRequired ? 'INSUFFICIENT_SCOPE' : 'FORBIDDEN',
                $scopeRequired ? 'Editorial scope is required.' : 'Akses artikel tidak diizinkan.',
                $scopeRequired ? ['required_scope' => 'mcp:editorial'] : [],
                $exception,
            );
        } catch (\Throwable $exception) {
            return ArticleTool::failure('INTERNAL_ERROR', 'Artikel tidak dapat dimuat. Silakan coba kembali.', [], $exception);
        }
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'trashed' => $schema->boolean()->description('Read a trashed article.'),
            'id' => $schema->integer()->description('Article database ID. Provide this or slug.'),
            'slug' => $schema->string()->description('Article slug. Provide this or id.'),
        ];
    }

    /** @return array<string, Type> */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required(),
            'status' => $schema->string()->required(),
            'deleted_at' => $schema->string(),
            'is_sticky' => $schema->boolean()->required(),
            'canonical_url' => $schema->string(),
            'noindex' => $schema->boolean()->required(),
            'allow_comments' => $schema->boolean()->required(),
            'product_ids' => $schema->array()->items($schema->integer())->required(),
            'featured_image_url' => $schema->string(),
            'media' => $schema->array()->items($schema->object([
                'id' => $schema->integer()->required(),
                'collection' => $schema->string()->required(),
                'url' => $schema->string()->required(),
                'mime_type' => $schema->string()->required(),
                'bytes' => $schema->integer()->required(),
                'alt_text' => $schema->string()->required(),
                'caption' => $schema->string()->required(),
            ]))->required(),
            'title' => $schema->string()->required(),
            'slug' => $schema->string()->required(),
            'excerpt' => $schema->string(),
            'content' => $schema->string()->required(),
            'published_at' => $schema->string(),
            'reading_time_minutes' => $schema->integer(),
            'seo_title' => $schema->string(),
            'seo_description' => $schema->string(),
            'categories' => $schema->array()->items($schema->object([
                'id' => $schema->integer()->required(),
                'name' => $schema->string()->required(),
                'slug' => $schema->string()->required(),
            ]))->required(),
            'tags' => $schema->array()->items($schema->object([
                'id' => $schema->integer()->required(),
                'name' => $schema->string()->required(),
                'slug' => $schema->string()->required(),
            ]))->required(),
        ];
    }
}
