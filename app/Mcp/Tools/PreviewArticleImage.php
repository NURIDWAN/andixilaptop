<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Checks a direct HTTPS image URL without changing any article. Use this before attaching an image.')]
class PreviewArticleImage extends Tool
{
    public function handle(Request $request): Response
    {
        try {
            $data = $request->validate([
                'image_url' => ['required', 'url', 'starts_with:https://'],
            ]);
            $host = strtolower((string) parse_url($data['image_url'], PHP_URL_HOST));
            if ($host === 'pinterest.com' || str_ends_with($host, '.pinterest.com')) {
                return Response::text('Pinterest page URLs are not accepted.');
            }

            $response = Http::timeout(10)->connectTimeout(5)->accept('image/*')->get($data['image_url']);
            if (! $response->successful()) {
                return Response::text('Image URL returned HTTP '.$response->status().'.');
            }
            $body = $response->body();
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $size = @getimagesizefromstring($body);
            if (! isset($allowed[$mime]) || strlen($body) > 5 * 1024 * 1024 || $size === false) {
                return Response::text('Only valid JPEG, PNG, or WebP images up to 5 MB are accepted.');
            }

            return Response::text(json_encode([
                'valid' => true, 'image_url' => $data['image_url'], 'mime' => $mime,
                'extension' => $allowed[$mime], 'bytes' => strlen($body),
                'width' => $size[0], 'height' => $size[1],
                'message' => 'Preview only. No article was changed. Ask for explicit confirmation before attaching.',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable) {
            return Response::text('Unable to preview image URL.');
        }
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return ['image_url' => $schema->string()->description('Direct HTTPS image URL, not a Pinterest page URL.')];
    }
}
