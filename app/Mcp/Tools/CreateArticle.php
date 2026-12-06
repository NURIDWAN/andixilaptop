<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('create_article')]
#[Description('Creates an article draft with content, SEO, categories, tags and related products.')]
class CreateArticle extends ArticleTool
{
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'slug' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'canonical_url' => ['nullable', 'url:http,https', 'max:255'],
            'noindex' => ['nullable', 'boolean'],
            'allow_comments' => ['nullable', 'boolean'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'distinct', 'exists:post_categories,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'distinct', 'exists:post_tags,id'],

            'is_sticky' => ['sometimes', 'boolean'],
            'product_ids' => ['sometimes', 'array'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
        ];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        $post = $editor->create($user, $data);

        return ['message' => 'Artikel berhasil disimpan.', ...$editor->summary($post)];
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'is_sticky' => $schema->boolean()->description('Mark this article as featured.'),
            'product_ids' => $schema->array()->items($schema->integer())->description('Replace related catalog product IDs.'),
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
