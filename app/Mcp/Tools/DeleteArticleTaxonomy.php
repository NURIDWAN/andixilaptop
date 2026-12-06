<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use App\Services\Article\ArticleTaxonomy;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('delete_article_taxonomy')]
#[IsDestructive]
#[Description('Deletes a category or tag after explicit confirmation. Removes its article associations. Child categories become root categories. Requires publisher access.')]
class DeleteArticleTaxonomy extends ArticleTool
{
    protected function rules(): array
    {
        return ['type' => ['required', 'in:category,tag'], 'id' => ['required', 'integer', 'min:1'], 'confirmed' => ['required', 'boolean', 'accepted']];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        return app(ArticleTaxonomy::class)->delete($user, $data['type'], $data['id']);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->enum(['category', 'tag'])->required(), 'id' => $schema->integer()->required(),
            'confirmed' => $schema->boolean()->required()->description('Confirm deleting the taxonomy and removing its article associations.'),
        ];
    }
}
