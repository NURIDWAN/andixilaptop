<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use App\Services\Article\ArticleMedia;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_article_media')]
#[IsReadOnly]
#[Description('Lists images belonging to an accessible article, including gallery, featured image, Open Graph image, alt text and captions. Supports search and pagination.')]
class ListArticleMedia extends ArticleTool
{
    protected function rules(): array
    {
        return ['id' => ['required', 'integer', 'min:1'], 'search' => ['nullable', 'string', 'max:100'], 'page' => ['sometimes', 'integer', 'min:1']];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        $post = $editor->find($user, $data);
        $page = $post->media()->whereIn('collection_name', ['featured_image', 'gallery', 'open_graph'])
            ->when(filled($data['search'] ?? null), fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.$data['search'].'%')
                ->orWhere('custom_properties->alt_text', 'like', '%'.$data['search'].'%')
                ->orWhere('custom_properties->caption', 'like', '%'.$data['search'].'%')))
            ->orderByDesc('id')->paginate(25, ['*'], 'page', $data['page'] ?? 1);

        return [
            'media' => $page->getCollection()->map(fn ($media) => app(ArticleMedia::class)->summary($media))->all(),
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer()->required(), 'search' => $schema->string(), 'page' => $schema->integer()];
    }
}
