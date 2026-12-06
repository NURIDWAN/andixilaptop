<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use App\Services\Article\ArticleTaxonomy;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('save_article_taxonomy')]
#[Description('Creates or updates a blog category or tag. Omit ID to create. Categories support parent-child hierarchy and SEO. Requires Editor, Admin or Owner access.')]
class SaveArticleTaxonomy extends ArticleTool
{
    protected function rules(): array
    {
        return [
            'type' => ['required', 'in:category,tag'], 'id' => ['sometimes', 'integer', 'min:1'],
            'name' => ['required_without:id', 'string', 'max:255'], 'slug' => ['sometimes', 'required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:post_categories,id'],
            'description' => ['nullable', 'string'], 'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        return app(ArticleTaxonomy::class)->save($user, $data);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->enum(['category', 'tag'])->required(), 'id' => $schema->integer(),
            'name' => $schema->string(), 'slug' => $schema->string(),
            'parent_id' => $schema->integer()->nullable()->description('Category parent ID, or null to make a root category.'),
            'description' => $schema->string(), 'seo_title' => $schema->string(), 'seo_description' => $schema->string(),
        ];
    }
}
