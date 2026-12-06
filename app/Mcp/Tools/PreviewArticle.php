<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('preview_article')]
#[Description('Returns a staff-only preview URL for an article. Opening the URL requires signing in to Andixi with an authorized staff account.')]
class PreviewArticle extends ArticleTool
{
    protected function rules(): array
    {
        return ['id' => ['required', 'integer', 'min:1']];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        $post = $editor->find($user, $data);

        return [...$editor->summary($post), 'preview_url' => route('articles.preview', $post->id)];
    }

    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer()->required()];
    }
}
