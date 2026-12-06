<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use App\Services\Article\ArticleMedia;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('remove_article_featured_image')]
#[Description('Removes the featured-image assignment after explicit confirmation. The image remains in the article gallery.')]
class RemoveArticleFeaturedImage extends ArticleTool
{
    protected function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'min:1', 'required_without:slug'],
            'slug' => ['nullable', 'string', 'max:255', 'required_without:id'],
            'confirmed' => ['required', 'boolean', 'accepted'],
        ];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        return app(ArticleMedia::class)->removeFeatured($user, $data);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer(), 'slug' => $schema->string(), 'confirmed' => $schema->boolean()->required()];
    }
}
