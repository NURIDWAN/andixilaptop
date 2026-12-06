<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use App\Services\Article\ArticleImageDownloader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('preview_article_image')]
#[Description('Validates an image at an approved HTTPS source without saving it. Returns image dimensions, MIME type and byte size.')]
class PreviewArticleImage extends ArticleTool
{
    protected function rules(): array
    {
        return ['image_url' => ['required', 'url:https', 'max:8192']];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        $image = app(ArticleImageDownloader::class)->download($data['image_url']);

        return ['valid' => true, 'mime' => $image['mime_type'], ...Arr::except($image, ['body'])];
    }

    public function schema(JsonSchema $schema): array
    {
        return ['image_url' => $schema->string()->required()->description('Approved HTTPS direct image URL.')];
    }
}
