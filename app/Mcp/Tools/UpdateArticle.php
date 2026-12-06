<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Arr;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('update_article')]
#[Description('Updates supplied article fields. Use publish_article, schedule_article or change_article_status for publication changes.')]
class UpdateArticle extends ArticleTool
{
    protected function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'min:1', 'required_without:slug'],
            'slug' => ['nullable', 'string', 'max:255', 'required_without:id'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'new_slug' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'required', 'in:draft,pending_review,private'],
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
        $post = $editor->update($user, $data, Arr::except($data, ['id', 'slug']));

        return ['message' => 'Artikel berhasil disimpan.', ...$editor->summary($post)];
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'is_sticky' => $schema->boolean()->description('Mark this article as featured.'),
            'product_ids' => $schema->array()->items($schema->integer())->description('Replace related catalog product IDs.'),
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

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'message' => $schema->string()->required(),
            'id' => $schema->integer()->required(),
            'title' => $schema->string()->required(),
            'slug' => $schema->string()->required(),
            'status' => $schema->string()->required(),
            'published_at' => $schema->string(),
            'deleted_at' => $schema->string(),
        ];
    }
}
