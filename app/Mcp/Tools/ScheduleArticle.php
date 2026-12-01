<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Schedules an article for future publication after explicit confirmation. Only authorized publishers can use this tool. It never publishes immediately.')]
class ScheduleArticle extends Tool
{
    public function handle(Request $request): Response
    {
        try {
            $data = $request->validate([
                'id' => ['nullable', 'integer', 'min:1', 'required_without:slug'],
                'slug' => ['nullable', 'string', 'max:255', 'required_without:id'],
                'published_at' => ['required', 'date'],
                'confirmed' => ['required', 'accepted'],
            ]);

            $post = isset($data['id'])
                ? Post::query()->whereKey($data['id'])->first()
                : Post::query()->where('slug', $data['slug'])->first();
            $user = auth('api')->user() ?? auth()->user();

            if (! $post) {
                return Response::text('Article not found.');
            }
            if (! $user instanceof User || Gate::forUser($user)->denies('publish', $post)) {
                return Response::text('You are not authorized to schedule this article.');
            }

            $publishedAt = Carbon::parse($data['published_at']);
            if (! $publishedAt->isFuture()) {
                return Response::text('The publication time must be in the future.');
            }

            $post->update([
                'status' => PostStatus::Scheduled,
                'published_at' => $publishedAt,
            ]);

            return Response::text(json_encode([
                'message' => 'Article scheduled.',
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'status' => $post->fresh()->status->value,
                'published_at' => $post->fresh()->published_at?->toIso8601String(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable) {
            return Response::text('Unable to schedule article.');
        }
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Article database ID.'),
            'slug' => $schema->string()->description('Article slug.'),
            'published_at' => $schema->string()->description('Future publication date/time, preferably ISO 8601 with timezone.'),
            'confirmed' => $schema->boolean()->description('Must be true after explicit user confirmation.'),
        ];
    }
}
