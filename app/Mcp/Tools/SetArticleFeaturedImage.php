<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use App\Services\Article\ArticleMedia;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('set_article_featured_image')]
#[Description('Attaches or replaces an article featured image from an approved HTTPS source after explicit confirmation. Previous images remain available in the article gallery.')]
class SetArticleFeaturedImage extends ArticleTool
{
    protected function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'min:1', 'required_without:slug'],
            'slug' => ['nullable', 'string', 'max:255', 'required_without:id'],
            'image_url' => ['required', 'url:https', 'max:8192'],
            'alt_text' => ['nullable', 'string', 'max:255'], 'confirmed' => ['required', 'boolean', 'accepted'],
        ];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        return app(ArticleMedia::class)->upload($user, $data);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer(), 'slug' => $schema->string(),
            'image_url' => $schema->string()->required(), 'alt_text' => $schema->string(),
            'confirmed' => $schema->boolean()->required()->description('True after explicit user confirmation.'),
        ];
    }
}
