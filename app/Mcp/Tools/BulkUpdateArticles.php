<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('bulk_update_articles')]
#[Description('Applies one action to up to 50 article IDs atomically. Supports publication, draft, review, private, trash or replacement categories. Requires explicit confirmation and access to every target.')]
class BulkUpdateArticles extends ArticleTool
{
    protected function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'action' => ['required', 'in:publish,draft,pending_review,private,trash,categories'],
            'category_ids' => ['required_if:action,categories', 'array'],
            'category_ids.*' => ['integer', 'distinct', 'exists:post_categories,id'],
            'confirmed' => ['required', 'boolean', 'accepted'],
        ];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        return ['articles' => $editor->bulk($user, $data['ids'], $data['action'], $data['category_ids'] ?? [])];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'ids' => $schema->array()->items($schema->integer())->required(),
            'action' => $schema->string()->enum(['publish', 'draft', 'pending_review', 'private', 'trash', 'categories'])->required(),
            'category_ids' => $schema->array()->items($schema->integer())->description('Replacement category IDs for the categories action.'),
            'confirmed' => $schema->boolean()->required()->description('True after explicit user confirmation of the targets and action.'),
        ];
    }
}
