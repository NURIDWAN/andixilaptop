<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('change_article_status')]
#[Description('Changes an article to draft, pending review or private after confirmation. Choosing draft also cancels scheduled publication or withdraws a published article. Requires publisher access for published or scheduled articles.')]
class ChangeArticleStatus extends ArticleTool
{
    protected function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:draft,pending_review,private'],
            'confirmed' => ['required', 'boolean', 'accepted'],
        ];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        return $editor->summary($editor->transition($user, $data, $data['status']));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required(),
            'status' => $schema->string()->enum(['draft', 'pending_review', 'private'])->required(),
            'confirmed' => $schema->boolean()->required()->description('True after explicit user confirmation.'),
        ];
    }
}
