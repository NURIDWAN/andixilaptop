<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Post;
use App\Services\Article\ArticleAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

#[Name('list_articles')]
#[Description('Lists accessible articles. Defaults to published articles. Editorial scope supports every status and trash. Supply page for pagination metadata.')]
class ListArticles extends Tool
{
    public function handle(Request $request): Response
    {
        try {
            $validated = $request->validate([
                'search' => ['nullable', 'string', 'max:100'],
                'limit' => ['nullable', 'integer', 'min:1', 'max:25'],
                'status' => ['nullable', 'in:all,draft,pending_review,scheduled,published,private'],
                'trashed' => ['sometimes', 'boolean'],
                'page' => ['sometimes', 'integer', 'min:1'],
            ]);

            if ($validated['trashed'] ?? false) {
                app(ArticleAccess::class)->remoteUser();
            }

            $query = app(ArticleAccess::class)->remoteQuery()
                ->when($validated['trashed'] ?? false, fn ($query) => $query->onlyTrashed())
                ->when(($validated['status'] ?? 'published') !== 'all', fn ($query) => $query->where('status', $validated['status'] ?? 'published'))
                ->latest('published_at')->orderByDesc('id');

            if (filled($validated['search'] ?? null)) {
                $search = trim((string) $validated['search']);
                $query->where(fn ($builder) => $builder
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%"));
            }

            $limit = (int) ($validated['limit'] ?? 10);
            $page = $query->paginate($limit, ['id', 'title', 'slug', 'excerpt', 'status', 'published_at', 'reading_time_minutes', 'deleted_at'], 'page', $validated['page'] ?? 1);
            $articles = $page->getCollection()->map(fn (Post $post): array => [
                'id' => $post->id, 'title' => $post->title, 'slug' => $post->slug,
                'excerpt' => $post->excerpt, 'status' => $post->status->value,
                'published_at' => $post->published_at?->toIso8601String(),
                'reading_time_minutes' => $post->reading_time_minutes,
                'deleted_at' => $post->deleted_at?->toIso8601String(),
            ])->all();

            return Response::json(isset($validated['page']) ? [
                'articles' => $articles, 'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(), 'total' => $page->total(),
            ] : $articles);
        } catch (ValidationException $exception) {
            return ArticleTool::failure('INVALID_ARGUMENT', 'Periksa kembali isian.', ['errors' => $exception->errors()]);
        } catch (AuthorizationException $exception) {
            return ArticleTool::failure('FORBIDDEN', 'Akun tidak memiliki permission untuk membaca artikel.', [], $exception);
        } catch (HttpExceptionInterface $exception) {
            $scopeRequired = str_contains(mb_strtolower($exception->getMessage()), 'scope');

            return ArticleTool::failure(
                $scopeRequired ? 'INSUFFICIENT_SCOPE' : 'FORBIDDEN',
                $scopeRequired ? 'MCP read scope is required.' : 'Akses daftar artikel tidak diizinkan.',
                $scopeRequired ? ['required_scope' => 'mcp:use'] : [],
                $exception,
            );
        } catch (\Throwable $exception) {
            return ArticleTool::failure('INTERNAL_ERROR', 'Daftar artikel tidak dapat dimuat. Silakan coba kembali.', [], $exception);
        }
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'page' => $schema->integer()->description('Page number. Enables a paginated response.'),
            'status' => $schema->string()->enum(['all', 'draft', 'pending_review', 'scheduled', 'published', 'private']),
            'trashed' => $schema->boolean()->description('List only trashed articles.'),
            'search' => $schema->string()->description('Optional text to search in the title or excerpt.'),
            'limit' => $schema->integer()->description('Maximum number of articles to return, from 1 to 25.'),
        ];
    }
}
