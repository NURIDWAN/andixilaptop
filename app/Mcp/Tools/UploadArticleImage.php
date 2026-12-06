<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use App\Services\Article\ArticleMedia;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('upload_article_image')]
#[Description('Previews or uploads an article image from an approved HTTPS source or ChatGPT file. Supports featured_image, gallery and open_graph collections. Set confirmed=true after explicit user confirmation to save. Accepts valid JPEG, PNG or WebP up to 5 MB.')]
class UploadArticleImage extends ArticleTool
{
    public function __construct()
    {
        $this->setMeta('openai/fileParams', ['file']);
        $this->setMeta('openai/toolInvocation/invoking', 'Memproses gambar…');
        $this->setMeta('openai/toolInvocation/invoked', 'Gambar siap ditinjau');
    }

    protected function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'min:1', 'required_without:slug'],
            'slug' => ['nullable', 'string', 'max:255', 'required_without:id'],
            'image_url' => ['nullable', 'url:https', 'max:8192', 'required_without:file'],
            'file' => ['nullable', 'array', 'required_without:image_url'],
            'file.download_url' => ['required_with:file', 'url:https', 'max:8192'],
            'file.file_id' => ['required_with:file', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'], 'caption' => ['nullable', 'string', 'max:1000'],
            'collection' => ['sometimes', 'in:featured_image,gallery,open_graph'],
            'confirmed' => ['required', 'boolean'],
        ];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        return app(ArticleMedia::class)->upload($user, $data);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'collection' => $schema->string()->enum(['featured_image', 'gallery', 'open_graph'])->description('Defaults to featured_image. Use gallery for inline article images.'),
            'caption' => $schema->string(),
            'id' => $schema->integer()->description('Article database ID.'),
            'slug' => $schema->string()->description('Article slug.'),
            'image_url' => $schema->string()->description('Optional HTTPS direct image URL, not a Pinterest page URL.'),
            'file' => $schema->object([
                'download_url' => $schema->string()->required()->description('ChatGPT temporary HTTPS download URL.'),
                'file_id' => $schema->string()->required()->description('ChatGPT file identifier.'),
                'mime_type' => $schema->string()->description('Optional MIME type.'),
                'file_name' => $schema->string()->description('Optional original file name.'),
            ])->withoutAdditionalProperties()->description('ChatGPT image file. Use this instead of image_url.'),
            'alt_text' => $schema->string()->description('Optional accessible alt text.'),
            'confirmed' => $schema->boolean()->required()->description('Must be true after explicit user confirmation to attach or replace the image.'),
        ];
    }
}
