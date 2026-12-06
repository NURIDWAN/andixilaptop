<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('trash_article')]
#[Description('Moves an article to trash after explicit confirmation. It can be restored.')]
class TrashArticle extends ArticleTool
{
    protected function rules(): array
    {
        return ['id' => ['required', 'integer', 'min:1'], 'confirmed' => ['required', 'boolean', 'accepted']];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        return $editor->summary($editor->transition($user, $data, 'trash'));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required()->description('Article ID.'),
            'confirmed' => $schema->boolean()->required()->description('True after explicit user confirmation.'),
        ];
    }
}
