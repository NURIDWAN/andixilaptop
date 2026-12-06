<?php

use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Posts\PostResource;
use App\Mcp\Tools\ListArticlesMissingImages;
use App\Models\Post;
use App\Models\User;
use App\Services\Article\ArticleAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach ([UserRole::ContentStaff, UserRole::Editor, UserRole::Admin, UserRole::Owner, UserRole::Member] as $role) {
        Role::findOrCreate($role->value, 'web');
    }
    $this->writer = User::factory()->create(['is_active' => true]);
    $this->writer->assignRole(UserRole::ContentStaff->value);
    $this->other = User::factory()->create(['is_active' => true]);
    $this->other->assignRole(UserRole::ContentStaff->value);
    $this->post = Post::create([
        'author_id' => $this->writer->id,
        'title' => 'Panduan laptop', 'slug' => 'panduan-laptop',
        'content' => '<p>Isi panduan laptop.</p>', 'status' => PostStatus::Draft,
    ]);
});

it('BL-10 limits authors to their own articles in MCP and Filament', function () {
    expect(Gate::forUser($this->writer)->allows('view', $this->post))->toBeTrue()
        ->and(Gate::forUser($this->other)->allows('view', $this->post))->toBeFalse()
        ->and(Gate::forUser($this->other)->allows('update', $this->post))->toBeFalse();
    Passport::actingAs($this->other, ['mcp:use', 'mcp:editorial']);
    $response = app(ListArticlesMissingImages::class)->handle(new Request);
    expect(json_decode((string) $response->content(), true))->toBe([]);
    $this->actingAs($this->other);
    expect(PostResource::getEloquentQuery()->count())->toBe(0);
});

it('BL-10 prevents authors changing published and scheduled articles', function (PostStatus $status) {
    $this->post->update(['status' => $status]);
    expect(Gate::forUser($this->writer)->allows('update', $this->post))->toBeFalse()
        ->and(Gate::forUser($this->writer)->allows('delete', $this->post))->toBeFalse()
        ->and(Gate::forUser($this->writer)->allows('view', $this->post))->toBeTrue();
})->with([PostStatus::Published, PostStatus::Scheduled]);

it('BL-10 grants publishers access to every article', function (UserRole $role) {
    $this->other->syncRoles([$role->value]);
    expect(Gate::forUser($this->other)->allows('publish', Post::class))->toBeTrue()
        ->and(Gate::forUser($this->other)->allows('update', $this->post))->toBeTrue()
        ->and(app(ArticleAccess::class)->query($this->other)->count())->toBe(1);
})->with([UserRole::Editor, UserRole::Admin, UserRole::Owner]);

it('BL-10 rejects forged publication status in the server save path', function () {
    app(ArticleAccess::class)->validateSave($this->writer, ['status' => 'published'], $this->post);
})->throws(AuthorizationException::class);

it('BL-10 binds an author save to the current user', function () {
    $data = app(ArticleAccess::class)->validateSave($this->writer, [
        'author_id' => $this->other->id, 'status' => 'draft', 'published_at' => now(),
    ], $this->post);
    expect($data['author_id'])->toBe($this->writer->id)->and($data['published_at'])->toBeNull();
});

it('BL-10 rejects inactive accounts and members at the remote entry point', function (bool $active) {
    $this->other->syncRoles([$active ? UserRole::Member->value : UserRole::Editor->value]);
    $this->other->update(['is_active' => $active]);
    Passport::actingAs($this->other, ['mcp:use', 'mcp:editorial']);
    $this->postJson('/mcp/app', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list',
    ])->assertForbidden();
})->with([true, false]);

it('BL-10 checks role revocation even with an existing OAuth session', function () {
    $this->other->syncRoles([UserRole::Editor->value]);
    Passport::actingAs($this->other, ['mcp:use', 'mcp:editorial']);
    $this->other->syncRoles([Role::findByName(UserRole::Member->value, 'web')]);
    $this->postJson('/mcp/app', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list',
    ])->assertForbidden();
});
