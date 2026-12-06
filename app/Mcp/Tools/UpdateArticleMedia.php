<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use App\Services\Article\ArticleMedia;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('update_article_media')]
#[Description('Updates image alt text or caption, or assigns an article image as featured, Open Graph or gallery after confirmation. Image ownership is checked against the article.')]
class UpdateArticleMedia extends ArticleTool
{
    protected function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'], 'media_id' => ['required', 'integer', 'min:1'],
            'alt_text' => ['nullable', 'string', 'max:255'], 'caption' => ['nullable', 'string', 'max:1000'],
            'collection' => ['sometimes', 'in:featured_image,gallery,open_graph'],
            'confirmed' => ['required', 'boolean', 'accepted'],
        ];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        return app(ArticleMedia::class)->update($user, $data);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required(), 'media_id' => $schema->integer()->required(),
            'alt_text' => $schema->string(), 'caption' => $schema->string(),
            'collection' => $schema->string()->enum(['featured_image', 'gallery', 'open_graph']),
            'confirmed' => $schema->boolean()->required(),
        ];
    }
}
