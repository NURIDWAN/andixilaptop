<?php

use App\Enums\PostStatus;
use App\Mcp\Tools\BulkUpdateArticles;
use App\Mcp\Tools\ChangeArticleStatus;
use App\Mcp\Tools\CompareArticleRevisions;
use App\Mcp\Tools\GetArticle;
use App\Mcp\Tools\ListArticleRevisions;
use App\Mcp\Tools\ListArticles;
use App\Mcp\Tools\PublishArticle;
use App\Mcp\Tools\RestoreArticle;
use App\Mcp\Tools\RestoreArticleRevision;
use App\Mcp\Tools\ScheduleArticle;
use App\Mcp\Tools\TrashArticle;
use App\Mcp\Tools\UpdateArticle;
use App\Models\Post;
use App\Models\User;
use App\Services\Article\ArticleEditor;
use Illuminate\Database\QueryException;
use Laravel\Mcp\Request;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    foreach (['editor', 'content_staff'] as $role) {
        Role::findOrCreate($role, 'web');
    }
    $manageContent = Permission::findOrCreate('manage_content', 'web');
    $publishPosts = Permission::findOrCreate('publish_posts', 'web');
    Role::findByName('editor', 'web')->syncPermissions([$manageContent, $publishPosts]);
    Role::findByName('content_staff', 'web')->syncPermissions([$manageContent]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->editor = User::factory()->create(['is_active' => true]);
    $this->editor->assignRole('editor');
    $this->writer = User::factory()->create(['is_active' => true]);
    $this->writer->assignRole('content_staff');
    $this->post = Post::create([
        'author_id' => $this->writer->id, 'title' => 'Panduan editorial',
        'slug' => 'panduan-editorial', 'content' => '<p>Versi awal.</p>', 'status' => 'draft',
    ]);
    Passport::actingAs($this->editor, ['mcp:use', 'mcp:editorial']);
});

it('BL-10 advertises editorial OAuth scopes and requires explicit consent for writes', function () {
    $this->get('/.well-known/oauth-authorization-server')->assertJsonPath('scopes_supported.1', 'mcp:editorial');
    $this->get('/.well-known/oauth-protected-resource/mcp/app')->assertJsonPath('scopes_supported.1', 'mcp:editorial');
    Passport::actingAs($this->editor, ['mcp:use']);
    $response = $this->postJson('/mcp/app', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
        'params' => ['name' => 'publish_article', 'arguments' => ['id' => $this->post->id, 'confirmed' => true]],
    ])->assertForbidden()
        ->assertHeader('WWW-Authenticate', 'Bearer error="insufficient_scope", scope="mcp:editorial"')
        ->assertJsonPath('error.code', 'INSUFFICIENT_SCOPE')
        ->assertJsonPath('error.required_scope', 'mcp:editorial');
    expect(app(PublishArticle::class)->handle(new Request(['id' => $this->post->id, 'confirmed' => true]))->isError())->toBeTrue();
    expect($this->post->fresh()->status)->toBe(PostStatus::Draft);
});

it('BL-02 discovers all editorial tool schemas through the normal MCP endpoint', function () {
    $names = collect();
    $cursor = null;
    do {
        $response = $this->postJson('/mcp/app', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => array_filter(['cursor' => $cursor]),
        ])->assertOk();
        $names = $names->merge(collect($response->json('result.tools'))->pluck('name'));
        $cursor = $response->json('result.nextCursor');
    } while ($cursor);
    expect($names->unique()->sort()->values()->all())->toBe([
        'bulk_update_articles', 'change_article_status', 'compare_article_revisions',
        'create_article', 'delete_article_taxonomy', 'get_article', 'list_article_categories',
        'list_article_media', 'list_article_revisions', 'list_article_tags', 'list_articles',
        'list_articles_missing_images', 'preview_article', 'preview_article_image',
        'publish_article', 'remove_article_featured_image', 'restore_article',
        'restore_article_revision', 'save_article_taxonomy', 'schedule_article',
        'set_article_featured_image', 'trash_article', 'update_article', 'update_article_media',
        'upload_article_image',
    ]);

    $getArticle = $this->postJson('/mcp/app', [
        'jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list', 'params' => [],
    ])->json('result.tools');
    $getArticleSchema = collect($getArticle)->firstWhere('name', 'get_article');
    expect($getArticleSchema['outputSchema']['properties']['id']['type'])->toBe('integer')
        ->and($getArticleSchema['outputSchema']['properties']['content']['type'])->toBe('string');
});

it('BL-02 keeps the default published list and permits paginated editorial reads', function () {
    $default = app(ListArticles::class)->handle(new Request);
    expect(json_decode((string) $default->content(), true))->toBe([]);
    $page = app(ListArticles::class)->handle(new Request(['status' => 'all', 'page' => 1]));
    $data = json_decode((string) $page->content(), true);
    expect($data['total'])->toBe(1)->and($data['articles'][0]['status'])->toBe('draft');
    expect(app(GetArticle::class)->handle(new Request(['id' => $this->post->id]))->responses()->first()->isError())->toBeFalse();
    Passport::actingAs($this->editor, ['mcp:use']);
    expect(app(GetArticle::class)->handle(new Request(['id' => $this->post->id]))->isError())->toBeTrue();
});

it('BL-02 returns get_article as MCP structured content with its output contract', function () {
    $this->post->update(['status' => PostStatus::Published, 'published_at' => now()]);

    $response = $this->postJson('/mcp/app', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
        'params' => ['name' => 'get_article', 'arguments' => ['id' => $this->post->id]],
    ])->assertOk()->assertJsonPath('result.isError', false);

    expect($response->json('result.structuredContent.id'))->toBe($this->post->id)
        ->and($response->json('result.structuredContent.slug'))->toBe('panduan-editorial')
        ->and($response->json('result.content.0.type'))->toBe('text')
        ->and(json_decode($response->json('result.content.0.text'), true)['id'])->toBe($this->post->id);
});

it('BL-05 rejects an article update that contains no actual changes', function () {
    $response = app(UpdateArticle::class)->handle(new Request([
        'id' => $this->post->id,
        'title' => 'Panduan editorial',
    ]));

    expect($response->isError())->toBeTrue()
        ->and(json_decode((string) $response->content(), true)['error']['code'])->toBe('INVALID_ARGUMENT')
        ->and($this->post->fresh()->title)->toBe('Panduan editorial');
});

it('BL-02 lets a read-only token read any published article but not drafts', function () {
    $published = Post::create([
        'author_id' => $this->editor->id, 'title' => 'Published article',
        'slug' => 'published-article', 'content' => '<p>Published.</p>',
        'status' => PostStatus::Published, 'published_at' => now(),
    ]);
    Passport::actingAs($this->writer, ['mcp:use']);

    $response = app(GetArticle::class)->handle(new Request(['id' => $published->id]));
    expect($response->responses()->first()->isError())->toBeFalse()
        ->and(json_decode((string) $response->responses()->first()->content(), true)['id'])->toBe($published->id);
    expect(app(GetArticle::class)->handle(new Request(['id' => $this->post->id]))->isError())->toBeTrue();
});

it('BL-02 publishes through MCP once and preserves the original publication time on retries', function () {
    $input = ['id' => $this->post->id, 'confirmed' => true];
    $this->postJson('/mcp/app', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
        'params' => ['name' => 'publish_article', 'arguments' => $input],
    ])->assertOk()->assertJsonPath('result.isError', false);
    $publishedAt = $this->post->fresh()->published_at;
    $this->travel(5)->minutes();
    expect(app(PublishArticle::class)->handle(new Request($input))->isError())->toBeFalse()
        ->and($this->post->fresh()->published_at->equalTo($publishedAt))->toBeTrue();
});

it('BL-10 blocks author publication and requires confirmation from publishers', function () {
    expect(app(PublishArticle::class)->handle(new Request(['id' => $this->post->id]))->isError())->toBeTrue();
    Passport::actingAs($this->writer, ['mcp:editorial']);
    expect(app(PublishArticle::class)->handle(new Request(['id' => $this->post->id, 'confirmed' => true]))->isError())->toBeTrue()
        ->and($this->post->fresh()->status)->toBe(PostStatus::Draft);
});

it('BL-03 schedules with a timezone and cancels safely before scheduler execution', function () {
    $scheduled = app(ScheduleArticle::class)->handle(new Request([
        'id' => $this->post->id, 'confirmed' => true, 'published_at' => now()->addHour()->toIso8601String(),
    ]));
    expect($scheduled->isError())->toBeFalse()->and($this->post->fresh()->status)->toBe(PostStatus::Scheduled);
    app(ChangeArticleStatus::class)->handle(new Request(['id' => $this->post->id, 'status' => 'draft', 'confirmed' => true]));
    $this->travel(2)->hours();
    $this->artisan('posts:publish-scheduled')->assertSuccessful();
    expect($this->post->fresh()->status)->toBe(PostStatus::Draft)->and($this->post->fresh()->published_at)->toBeNull();
});

it('BL-03 rejects schedules in the past or without timezone', function (string $date) {
    expect(app(ScheduleArticle::class)->handle(new Request([
        'id' => $this->post->id, 'confirmed' => true, 'published_at' => $date,
    ]))->isError())->toBeTrue();
})->with(['2020-01-01T09:00:00+07:00', '2099-01-01 09:00:00']);

it('BL-03 publishes due articles once with model events', function () {
    $this->post->update(['status' => 'scheduled', 'published_at' => now()->subMinute()]);
    $editor = app(ArticleEditor::class);
    expect($editor->publishDue($this->post->id))->toBeTrue()
        ->and($editor->publishDue($this->post->id))->toBeFalse()
        ->and($this->post->fresh()->status)->toBe(PostStatus::Published);
});

it('BL-16 trashes and restores as draft without reviving publication or scheduling', function () {
    $this->post->update(['status' => 'published', 'published_at' => now()]);
    $input = new Request(['id' => $this->post->id, 'confirmed' => true]);
    expect(app(TrashArticle::class)->handle($input)->isError())->toBeFalse()
        ->and(Post::withTrashed()->find($this->post->id)->trashed())->toBeTrue();
    expect(app(RestoreArticle::class)->handle($input)->isError())->toBeFalse();
    $post = $this->post->fresh();
    expect($post->status)->toBe(PostStatus::Draft)->and($post->published_at)->toBeNull();
    expect(app(RestoreArticle::class)->handle($input)->isError())->toBeFalse();
});

it('BL-16 rolls back bulk changes when any target is inaccessible', function () {
    $other = Post::create(['author_id' => $this->editor->id, 'title' => 'Other', 'slug' => 'other', 'content' => 'Other', 'status' => 'draft']);
    Passport::actingAs($this->writer, ['mcp:editorial']);
    $response = app(BulkUpdateArticles::class)->handle(new Request([
        'ids' => [$this->post->id, $other->id], 'action' => 'trash', 'confirmed' => true,
    ]));
    expect($response->isError())->toBeTrue()->and(Post::count())->toBe(2);
});

it('BL-05 rolls back content revisions and redirects if saving relations fails', function () {
    try {
        app(ArticleEditor::class)->update($this->editor, ['id' => $this->post->id], [
            'title' => 'Changed', 'new_slug' => 'changed', 'category_ids' => [999999],
        ]);
        $this->fail('The invalid relation must fail.');
    } catch (QueryException) {
        expect($this->post->fresh()->title)->toBe('Panduan editorial')
            ->and($this->post->revisions()->count())->toBe(0);
        $this->assertDatabaseMissing('redirects', ['source_path' => '/blog/panduan-editorial']);
    }
});

it('BL-09 compares and restores revisions with the OAuth actor and preserves replaced content', function () {
    app(UpdateArticle::class)->handle(new Request(['id' => $this->post->id, 'content' => '<p>Versi baru.</p>']));
    $revision = $this->post->revisions()->firstOrFail();
    expect($revision->editor_id)->toBe($this->editor->id);
    $comparison = app(CompareArticleRevisions::class)->handle(new Request(['id' => $this->post->id, 'revision_id' => $revision->id]));
    expect(json_decode((string) $comparison->content(), true)['changed_fields'])->toContain('content');
    expect(app(RestoreArticleRevision::class)->handle(new Request([
        'id' => $this->post->id, 'revision_id' => $revision->id, 'confirmed' => true,
    ]))->isError())->toBeFalse();
    expect($this->post->fresh()->content)->toBe('<p>Versi awal.</p>')->and($this->post->revisions()->count())->toBe(2);
});

it('BL-09 denies access to revisions of other authors and prevents cross-article restoration', function () {
    $other = Post::create(['author_id' => $this->editor->id, 'title' => 'Other', 'slug' => 'other', 'content' => 'Other', 'status' => 'draft']);
    $other->update(['content' => 'Changed']);
    $revision = $other->revisions()->firstOrFail();
    expect(app(RestoreArticleRevision::class)->handle(new Request([
        'id' => $this->post->id, 'revision_id' => $revision->id, 'confirmed' => true,
    ]))->isError())->toBeTrue();
    Passport::actingAs($this->writer, ['mcp:editorial']);
    expect(app(ListArticleRevisions::class)->handle(new Request(['id' => $other->id]))->isError())->toBeTrue();
});

it('BL-02 renders a private server-side preview with noindex and sanitizes executable content', function () {
    $this->post->update(['content' => '<p>Preview text</p><script>alert(1)</script>']);
    $this->actingAs($this->writer, 'web')->get(route('articles.preview', $this->post))
        ->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Cache-Control', 'no-store, private')->assertSee('Preview text')->assertDontSee('<script>alert(1)</script>', false);
});

it('BL-02 protects preview access against other authors and inactive users', function () {
    $other = User::factory()->create(['is_active' => true]);
    $other->assignRole(Role::findByName('content_staff', 'web'));
    $this->actingAs($other, 'web')->get(route('articles.preview', $this->post))->assertForbidden();
    $this->writer->update(['is_active' => false]);
    $this->actingAs($this->writer, 'web')->get(route('articles.preview', $this->post))->assertForbidden();
});

it('BL-10 exposes canonical read tool names for read-only OAuth clients', function () {
    $this->post->update(['status' => 'published', 'published_at' => now()]);
    Passport::actingAs($this->editor, ['mcp:use']);
    $response = $this->postJson('/mcp/app', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
        'params' => ['name' => 'list_articles', 'arguments' => []],
    ])->assertOk()->assertJsonPath('result.isError', false);
    expect(json_decode($response->json('result.content.0.text'), true)[0]['id'])->toBe($this->post->id);
});

it('BL-10 registers OAuth clients with support for editorial consent', function () {
    $response = $this->postJson('/oauth/register', [
        'client_name' => 'Editorial test', 'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback'],
    ])->assertCreated()->assertJsonPath('scope', 'mcp:use mcp:editorial');
    $client = Passport::client()->newQuery()->findOrFail($response->json('client_id'));
    expect($client->hasScope('mcp:editorial'))->toBeTrue();
});

it('BL-05 reuses an old permalink without creating redirect loops', function () {
    $editor = app(ArticleEditor::class);
    $editor->update($this->editor, ['id' => $this->post->id], ['new_slug' => 'new-permalink']);
    $editor->update($this->editor, ['id' => $this->post->id], ['new_slug' => 'panduan-editorial']);
    $this->assertDatabaseHas('redirects', ['source_path' => '/blog/new-permalink', 'target_path' => '/blog/panduan-editorial', 'is_active' => true]);
    $this->assertDatabaseMissing('redirects', ['source_path' => '/blog/panduan-editorial', 'is_active' => true]);
});
