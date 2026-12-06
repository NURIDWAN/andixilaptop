<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('list_article_revisions')]
#[Description('Lists saved title, excerpt and content revisions for an accessible article. Use compare_article_revisions to inspect changes.')]
class ListArticleRevisions extends ArticleTool
{
    protected function rules(): array
    {
        return ['id' => ['required', 'integer', 'min:1'], 'page' => ['sometimes', 'integer', 'min:1']];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        $post = $editor->find($user, $data, trashed: true);
        $page = $post->revisions()->orderByDesc('id')->paginate(20, ['id', 'title', 'created_at'], 'page', $data['page'] ?? 1);

        return ['revisions' => $page->items(), 'current_page' => $page->currentPage(), 'last_page' => $page->lastPage()];
    }

    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer()->required(), 'page' => $schema->integer()];
    }
}
