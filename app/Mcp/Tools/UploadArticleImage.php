<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Resources\ArticleImageUploadApp;
use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\RendersApp;
use Laravel\Mcp\Server\Tool;

#[RendersApp(resource: ArticleImageUploadApp::class)]
#[Description('Previews or attaches an article featured image. ChatGPT can provide a file directly; JPG, JPEG, PNG, and WebP up to 5 MB are accepted. Run preview_article_image first, then use confirmed=true only after explicit user confirmation. The article is never published by this tool.')]
class UploadArticleImage extends Tool
{
    public function __construct()
    {
        $this->setMeta('openai/fileParams', ['file']);
        $this->setMeta('openai/toolInvocation/invoking', 'Memproses gambar…');
        $this->setMeta('openai/toolInvocation/invoked', 'Gambar siap ditinjau');
    }

    public function handle(Request $request): Response
    {
        try {
            $validated = $request->validate([
                'id' => ['nullable', 'integer', 'min:1', 'required_without:slug'],
                'slug' => ['nullable', 'string', 'max:255', 'required_without:id'],
                'image_url' => ['nullable', 'url', 'starts_with:https://', 'required_without:file'],
                'file' => ['nullable', 'array', 'required_without:image_url'],
                'file.download_url' => ['nullable', 'url', 'starts_with:https://', 'required_with:file'],
                'file.file_id' => ['nullable', 'string', 'max:255', 'required_with:file'],
                'file.mime_type' => ['nullable', 'string', 'max:100'],
                'file.file_name' => ['nullable', 'string', 'max:255'],
                'alt_text' => ['nullable', 'string', 'max:255'],
                'confirmed' => ['required', 'boolean'],
            ]);

            $post = isset($validated['id'])
                ? Post::query()->whereKey($validated['id'])->first()
                : Post::query()->where('slug', $validated['slug'])->first();
            $user = auth('api')->user() ?? auth()->user();

            if (! $post) {
                return Response::text('Article not found.');
            }
            if (! $user instanceof User || Gate::forUser($user)->denies('update', $post)) {
                return Response::text('You are not authorized to update this article.');
            }
            $imageUrl = $validated['image_url'] ?? $validated['file']['download_url'];
            if ($validated['image_url'] ?? false) {
                if (parse_url($imageUrl, PHP_URL_HOST) === 'pinterest.com' || str_ends_with((string) parse_url($imageUrl, PHP_URL_HOST), '.pinterest.com')) {
                    return Response::text('Pinterest page URLs are not accepted. Provide a permitted direct image URL.');
                }
            }

            $response = Http::timeout(10)->connectTimeout(5)->accept('image/*')->get($imageUrl);
            if (! $response->successful()) {
                return Response::text('Unable to download the image URL.');
            }

            $body = $response->body();
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $dimensions = @getimagesizefromstring($body);
            if (! isset($allowed[$mime]) || strlen($body) > 5 * 1024 * 1024 || $dimensions === false) {
                return Response::text('Only valid JPEG, PNG, or WebP images up to 5 MB are accepted.');
            }

            if ($validated['confirmed'] !== true) {
                return Response::text(json_encode([
                    'message' => 'Gambar berhasil diterima dan siap dipasang sebagai featured image. Minta konfirmasi eksplisit pengguna sebelum memanggil tool ini lagi dengan confirmed=true.',
                    'id' => $post->id,
                    'title' => $post->title,
                    'width' => $dimensions[0],
                    'height' => $dimensions[1],
                    'mime_type' => $mime,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }

            $post->clearMediaCollection('featured_image');
            $post->addMediaFromString($body)
                ->usingFileName('article-'.$post->id.'-'.uniqid().'.'.$allowed[$mime])
                ->withCustomProperties([
                    'source_url' => $imageUrl,
                    'alt_text' => $validated['alt_text'] ?? $post->title,
                    'width' => $dimensions[0],
                    'height' => $dimensions[1],
                ])
                ->toMediaCollection('featured_image');

            return Response::text(json_encode([
                'message' => 'Featured image attached.',
                'id' => $post->id,
                'title' => $post->title,
                'featured_image_url' => $post->fresh()->getFirstMediaUrl('featured_image'),
                'status' => $post->fresh()->status->value,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable) {
            return Response::text('Unable to upload article image.');
        }
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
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
            'confirmed' => $schema->boolean()->description('Must be true after explicit user confirmation to attach or replace the image.'),
        ];
    }
}
