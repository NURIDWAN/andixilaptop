<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\PostCategory;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('list_article_categories')]
#[Description('Lists available blog categories, including parent-child relationships, so the user can choose category IDs for an article. This tool is read-only.')]
class ListArticleCategories extends Tool
{
    public function handle(Request $request): Response
    {
        try {
            $validated = $request->validate([
                'search' => ['nullable', 'string', 'max:100'],
                'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            ]);

            $query = PostCategory::query()
                ->with('parent:id,name,slug')
                ->select(['id', 'parent_id', 'name', 'slug'])
                ->orderBy('name');

            if (filled($validated['search'] ?? null)) {
                $query->where(function ($builder) use ($validated): void {
                    $builder->where('name', 'like', '%'.$validated['search'].'%')
                        ->orWhere('slug', 'like', '%'.$validated['search'].'%');
                });
            }

            $categories = $query->limit($validated['limit'] ?? 100)->get();

            return Response::json([
                'categories' => $categories->map(fn (PostCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'parent' => $category->parent ? [
                        'id' => $category->parent->id,
                        'name' => $category->parent->name,
                        'slug' => $category->parent->slug,
                    ] : null,
                ])->values()->all(),
            ]);
        } catch (ValidationException $exception) {
            return ArticleTool::failure('INVALID_ARGUMENT', 'Periksa kembali isian.', ['errors' => $exception->errors()]);
        } catch (\Throwable $exception) {
            return ArticleTool::failure('INTERNAL_ERROR', 'Kategori artikel tidak dapat dimuat. Silakan coba kembali.', [], $exception);
        }
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Optional name or slug search.'),
            'limit' => $schema->integer()->description('Maximum number of categories, from 1 to 100.'),
        ];
    }
}
