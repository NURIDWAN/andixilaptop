<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Attaches or replaces an article featured image after explicit confirmation. The article is never published.')]
class SetArticleFeaturedImage extends Tool
{
    public function handle(Request $request): Response
    {
        try {
            $data = $request->validate([
                'id' => ['nullable', 'integer', 'min:1', 'required_without:slug'],
                'slug' => ['nullable', 'string', 'max:255', 'required_without:id'],
                'image_url' => ['required', 'url', 'starts_with:https://'],
                'alt_text' => ['nullable', 'string', 'max:255'],
                'confirmed' => ['required', 'accepted'],
            ]);
            $post = isset($data['id']) ? Post::find($data['id']) : Post::where('slug', $data['slug'])->first();
            $user = auth('api')->user() ?? auth()->user();
            if (! $post) {
                return Response::text('Article not found.');
            }
            if (! $user instanceof User || Gate::forUser($user)->denies('update', $post)) {
                return Response::text('You are not authorized to update this article.');
            }
            $host = strtolower((string) parse_url($data['image_url'], PHP_URL_HOST));
            if ($host === 'pinterest.com' || str_ends_with($host, '.pinterest.com')) {
                return Response::text('Pinterest page URLs are not accepted.');
            }
            $response = Http::timeout(10)->connectTimeout(5)->accept('image/*')->get($data['image_url']);
            $body = $response->body();
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (! $response->successful() || ! isset($allowed[$mime]) || strlen($body) > 5 * 1024 * 1024 || @getimagesizefromstring($body) === false) {
                return Response::text('Image failed validation. Run preview_article_image first.');
            }
            $post->clearMediaCollection('featured_image');
            $post->addMediaFromString($body)->usingFileName('article-'.$post->id.'-'.uniqid().'.'.$allowed[$mime])->withCustomProperties(['source_url' => $data['image_url'], 'alt_text' => $data['alt_text'] ?? $post->title])->toMediaCollection('featured_image');

            return Response::text(json_encode(['message' => 'Featured image attached or replaced.', 'id' => $post->id, 'featured_image_url' => $post->fresh()->getFirstMediaUrl('featured_image')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable) {
            return Response::text('Unable to set featured image.');
        }
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer(), 'slug' => $schema->string(), 'image_url' => $schema->string(), 'alt_text' => $schema->string(), 'confirmed' => $schema->boolean()->description('Must be true after explicit user confirmation.')];
    }
}
