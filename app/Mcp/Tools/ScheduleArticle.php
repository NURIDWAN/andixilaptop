<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('schedule_article')]
#[Description('Schedules or reschedules an article for future publication after explicit confirmation. Requires publisher access. Returns scheduled status until the scheduler publishes it.')]
class ScheduleArticle extends ArticleTool
{
    protected function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'min:1', 'required_without:slug'],
            'slug' => ['nullable', 'string', 'max:255', 'required_without:id'],
            'published_at' => ['required', 'date'],
            'confirmed' => ['required', 'boolean', 'accepted'],
        ];
    }

    protected function execute(User $user, array $data, ArticleEditor $editor): array
    {
        return ['message' => 'Artikel dijadwalkan.', ...$editor->summary($editor->transition($user, $data, 'schedule', $data['published_at']))];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Article ID.'),
            'slug' => $schema->string()->description('Article slug if ID is unavailable.'),
            'published_at' => $schema->string()->required()->description('Future ISO 8601 date with timezone, for example 2027-01-01T09:00:00+07:00.'),
            'confirmed' => $schema->boolean()->required()->description('True after explicit user confirmation.'),
        ];
    }
}
