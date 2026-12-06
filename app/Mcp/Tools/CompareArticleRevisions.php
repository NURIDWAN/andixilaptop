<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('compare_article_revisions')]
#[Description('Compares a saved revision with the current article, or two revisions of that same article. Returns both title/excerpt/content snapshots and the names of changed fields.')]
class CompareArticleRevisions extends ArticleTool
{
    protected function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
            'revision_id' => ['required', 'integer', 'min:1'],
            'other_revision_id' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        $post = $editor->find($user, $data, trashed: true);
        $fields = ['title', 'excerpt', 'content'];
        $before = $post->revisions()->whereKey($data['revision_id'])->firstOrFail()->only($fields);
        $after = isset($data['other_revision_id'])
            ? $post->revisions()->whereKey($data['other_revision_id'])->firstOrFail()->only($fields)
            : $post->only($fields);

        return [
            'before' => $before, 'after' => $after,
            'changed_fields' => array_values(array_filter($fields, fn (string $field) => $before[$field] !== $after[$field])),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required(),
            'revision_id' => $schema->integer()->required(),
            'other_revision_id' => $schema->integer()->description('Omit to compare with the current article.'),
        ];
    }
}
