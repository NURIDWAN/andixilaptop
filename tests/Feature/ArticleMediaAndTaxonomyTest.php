<?php

use App\Mcp\Tools\DeleteArticleTaxonomy;
use App\Mcp\Tools\ListArticleMedia;
use App\Mcp\Tools\SaveArticleTaxonomy;
use App\Mcp\Tools\UpdateArticleMedia;
use App\Mcp\Tools\UploadArticleImage;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use App\Services\Article\ArticleImageDownloader;
use App\Services\Content\SeoMetadataService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Request;
use Laravel\Passport\Passport;
use Mockery\MockInterface;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    Role::findOrCreate('editor', 'web');
    Role::findOrCreate('content_staff', 'web');
    $manageContent = Permission::findOrCreate('manage_content', 'web');
    $publishPosts = Permission::findOrCreate('publish_posts', 'web');
    Role::findByName('editor', 'web')->syncPermissions([$manageContent, $publishPosts]);
    Role::findByName('content_staff', 'web')->syncPermissions([$manageContent]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->editor = User::factory()->create(['is_active' => true]);
    $this->editor->assignRole('editor');
    $this->post = Post::create([
        'author_id' => $this->editor->id, 'title' => 'Media test', 'slug' => 'media-test',
        'content' => '<p>Content</p>', 'status' => 'draft',
    ]);
    Passport::actingAs($this->editor, ['mcp:editorial']);
    Storage::fake('public');
    config(['media-library.disk_name' => 'public', 'mcp.article_image_hosts' => ['images.example.test']]);
    Http::preventStrayRequests();
    $this->partialMock(ArticleImageDownloader::class, function (MockInterface $mock) {
        $mock->shouldAllowMockingProtectedMethods()->shouldReceive('resolveHost')->andReturn('93.184.216.34');
    });
});

it('BL-06 uploads a converted image with metadata and keeps the previous image in the gallery', function () {
    $image = UploadedFile::fake()->image('source.png', 100, 60);
    $imageContents = file_get_contents($image->getPathname());
    Http::fake(['https://images.example.test/*' => fn () => Http::response($imageContents, 200, ['Content-Type' => 'image/png'])]);
    $input = ['id' => $this->post->id, 'image_url' => 'https://images.example.test/image.png', 'confirmed' => true, 'alt_text' => 'Laptop', 'caption' => 'Foto laptop'];
    $response = app(UploadArticleImage::class)->handle(new Request($input));
    expect($response->isError())->toBeFalse();
    $first = $this->post->fresh()->getFirstMedia('featured_image');
    expect($first->mime_type)->toBe('image/webp')->and($first->getCustomProperty('alt_text'))->toBe('Laptop');
    expect(app(UploadArticleImage::class)->handle(new Request($input))->isError())->toBeFalse();
    expect($first->fresh()->collection_name)->toBe('gallery');
    Storage::disk('public')->assertExists($first->getPathRelativeToRoot());
    expect($this->post->fresh()->media()->where('collection_name', 'featured_image')->count())->toBe(1);
});

it('BL-06 leaves the existing image intact on validation or download failures', function (string $failure) {
    $existing = $this->post->addMedia(UploadedFile::fake()->image('old.png'))->toMediaCollection('featured_image');
    $responses = [
        'invalid' => Http::response('invalid image', 200),
        'oversized' => Http::response('body', 200, ['Content-Length' => 6 * 1024 * 1024]),
        'redirect' => Http::response('', 302, ['Location' => 'http://169.254.169.254/metadata']),
        'unavailable' => Http::response('', 503),
    ];
    Http::fake(['https://images.example.test/*' => $responses[$failure]]);
    $response = app(UploadArticleImage::class)->handle(new Request([
        'id' => $this->post->id, 'image_url' => 'https://images.example.test/image.png', 'confirmed' => true,
    ]));
    expect($response->isError())->toBeTrue()->and($this->post->fresh()->getFirstMedia('featured_image')->id)->toBe($existing->id);
    Storage::disk('public')->assertExists($existing->getPathRelativeToRoot());
})->with(['invalid', 'oversized', 'redirect', 'unavailable']);

it('BL-06 rejects private network destinations before downloading', function () {
    $this->partialMock(ArticleImageDownloader::class, function (MockInterface $mock) {
        $mock->shouldAllowMockingProtectedMethods()->shouldReceive('resolveHost')->andReturn('127.0.0.1');
    });
    $response = app(UploadArticleImage::class)->handle(new Request([
        'id' => $this->post->id, 'image_url' => 'https://images.example.test/image.png', 'confirmed' => true,
    ]));
    expect($response->isError())->toBeTrue();
    Http::assertNothingSent();
});

it('BL-06 previews ChatGPT file attachments without persisting media', function () {
    $image = UploadedFile::fake()->image('source.png');
    Http::fake(['https://images.example.test/*' => Http::response(file_get_contents($image->getPathname()))]);
    $response = app(UploadArticleImage::class)->handle(new Request([
        'id' => $this->post->id, 'file' => ['file_id' => 'test-file', 'download_url' => 'https://images.example.test/image.png'], 'confirmed' => false,
    ]));
    expect($response->isError())->toBeFalse()->and($this->post->media()->count())->toBe(0);
});

it('BL-06 restricts image metadata changes to the owning article', function () {
    $other = Post::create(['author_id' => $this->editor->id, 'title' => 'Other', 'slug' => 'other', 'content' => 'Other', 'status' => 'draft']);
    $image = $other->addMedia(UploadedFile::fake()->image('other.png'))->toMediaCollection('gallery');
    $response = app(UpdateArticleMedia::class)->handle(new Request([
        'id' => $this->post->id, 'media_id' => $image->id, 'alt_text' => 'Changed', 'confirmed' => true,
    ]));
    expect($response->isError())->toBeTrue()->and($image->fresh()->getCustomProperty('alt_text'))->toBeNull();
});

it('BL-08 selects a dedicated Open Graph image and searches article image metadata', function () {
    $image = $this->post->addMedia(UploadedFile::fake()->image('og.png'))->toMediaCollection('gallery');
    $response = app(UpdateArticleMedia::class)->handle(new Request([
        'id' => $this->post->id, 'media_id' => $image->id, 'collection' => 'open_graph', 'alt_text' => 'Panduan laptop', 'confirmed' => true,
    ]));
    expect($response->isError())->toBeFalse();
    $post = $this->post->fresh();
    expect(app(SeoMetadataService::class)->blogPost($post)['image'])->toEndWith('/storage/'.$image->id.'/og.png');
    $listed = app(ListArticleMedia::class)->handle(new Request(['id' => $post->id, 'search' => 'Panduan']));
    expect(json_decode((string) $listed->content(), true)['media'])->toHaveCount(1);
});

it('BL-04 creates nested categories and rejects cyclic parent changes', function () {
    $parent = PostCategory::create(['name' => 'Parent', 'slug' => 'parent']);
    $response = app(SaveArticleTaxonomy::class)->handle(new Request(['type' => 'category', 'name' => 'Child', 'parent_id' => $parent->id]));
    expect($response->isError())->toBeFalse();
    $child = json_decode((string) $response->content(), true);
    expect(app(SaveArticleTaxonomy::class)->handle(new Request(['type' => 'category', 'id' => $parent->id, 'parent_id' => $child['id']]))->isError())->toBeTrue()
        ->and($parent->fresh()->parent_id)->toBeNull();
});

it('BL-04 deletes taxonomy associations explicitly and makes children root categories', function () {
    $parent = PostCategory::create(['name' => 'Parent', 'slug' => 'parent']);
    $child = PostCategory::create(['name' => 'Child', 'slug' => 'child', 'parent_id' => $parent->id]);
    $this->post->categories()->attach($parent);
    expect(app(DeleteArticleTaxonomy::class)->handle(new Request(['type' => 'category', 'id' => $parent->id, 'confirmed' => true]))->isError())->toBeFalse()
        ->and($this->post->categories()->count())->toBe(0)->and($child->fresh()->parent_id)->toBeNull();
});

it('BL-10 lets authors select taxonomy but denies taxonomy management', function () {
    $writer = User::factory()->create(['is_active' => true]);
    $writer->assignRole(Role::findByName('content_staff', 'web'));
    Passport::actingAs($writer, ['mcp:editorial']);
    expect(app(SaveArticleTaxonomy::class)->handle(new Request(['type' => 'tag', 'name' => 'Forbidden']))->isError())->toBeTrue();
});
