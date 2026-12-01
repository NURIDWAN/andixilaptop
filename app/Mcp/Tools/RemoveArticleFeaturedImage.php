<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Removes the featured image from an article after explicit confirmation. It does not delete the article.')]
class RemoveArticleFeaturedImage extends Tool
{
    public function handle(Request $request): Response
    {
        try {
            $data = $request->validate(['id' => ['nullable', 'integer', 'min:1', 'required_without:slug'], 'slug' => ['nullable', 'string', 'max:255', 'required_without:id'], 'confirmed' => ['required', 'accepted']]);
            $post = isset($data['id']) ? Post::find($data['id']) : Post::where('slug', $data['slug'])->first();
            $user = auth('api')->user() ?? auth()->user();
            if (! $post) {
                return Response::text('Article not found.');
            }
            if (! $user instanceof User || Gate::forUser($user)->denies('update', $post)) {
                return Response::text('You are not authorized to update this article.');
            }
            $post->clearMediaCollection('featured_image');

            return Response::text(json_encode(['message' => 'Featured image removed.', 'id' => $post->id], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable) {
            return Response::text('Unable to remove featured image.');
        }
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer(), 'slug' => $schema->string(), 'confirmed' => $schema->boolean()->description('Must be true after explicit user confirmation.')];
    }
}
