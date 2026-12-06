<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('restore_article_revision')]
#[Description('Restores title, excerpt and content from an article revision after explicit confirmation. The replaced content is saved as a revision. Published and scheduled articles require publisher access.')]
class RestoreArticleRevision extends ArticleTool
{
    protected function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
            'revision_id' => ['required', 'integer', 'min:1'],
            'confirmed' => ['required', 'boolean', 'accepted'],
        ];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        return $editor->summary($editor->restoreRevision($user, $data['id'], $data['revision_id']));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required(), 'revision_id' => $schema->integer()->required(),
            'confirmed' => $schema->boolean()->required()->description('True after explicit user confirmation.'),
        ];
    }
}
