<?php

use App\Enums\MarketingContentStatus;
use App\Enums\MarketingPublicationStatus;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\Marketing\MarketingContentService;
use App\Services\Marketing\MarketingPublicationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    config()->set('services.tebar.api_key', 'tb_test_secret_key');
    config()->set('services.tebar.base_url', 'https://api.tebar.app/v1');
    config()->set('services.tebar.webhook_secret', 'whsec_test_secret');
});

it('syncs connected social accounts from Tebar API', function () {
    Http::fake([
        'https://api.tebar.app/v1/accounts' => Http::response([
            'data' => [
                [
                    'id' => '11111111-1111-4111-8111-111111111111',
                    'profile_id' => '22222222-2222-4222-8222-222222222222',
                    'platform' => 'instagram',
                    'username' => 'andixilaptop',
                    'display_name' => 'Andixi Laptop Official',
                    'avatar_url' => 'https://example.com/avatar.jpg',
                    'status' => 'active',
                ],
                [
                    'id' => '33333333-3333-4333-8333-333333333333',
                    'platform' => 'x',
                    'username' => 'andixi_id',
                    'display_name' => 'Andixi ID',
                    'status' => 'active',
                ],
            ],
        ], 200),
    ]);

    $count = app(MarketingPublicationService::class)->syncSocialAccounts();

    expect($count)->toBe(2)
        ->and(SocialAccount::query()->count())->toBe(2)
        ->and(SocialAccount::query()->where('platform', 'instagram')->first()?->username)->toBe('andixilaptop');
});

it('creates idea, converts to draft, duplicates, and validates platform constraints', function () {
    $user = User::factory()->create();
    $ig = SocialAccount::query()->create([
        'external_id' => 'acc-ig-1',
        'platform' => 'instagram',
        'username' => 'andixilaptop',
        'status' => 'active',
    ]);

    $service = app(MarketingContentService::class);
    $idea = $service->create([
        'title' => 'Tips Merawat Baterai MacBook',
        'category' => 'Edukasi',
        'idea_description' => 'Bahasan cycle count dan charger ori',
        'status' => 'idea',
        'social_account_ids' => [$ig->id],
    ], $user);

    expect($idea->status)->toBe(MarketingContentStatus::Idea)
        ->and($idea->activityLogs)->toHaveCount(1);

    $draft = $service->moveToStatus($idea, MarketingContentStatus::Draft, $user);
    expect($draft->status)->toBe(MarketingContentStatus::Draft);

    $copy = $service->duplicate($draft, $user);
    expect($copy->title)->toBe('Tips Merawat Baterai MacBook (Salinan)')
        ->and($copy->status)->toBe(MarketingContentStatus::Draft)
        ->and($copy->platforms)->toHaveCount(1);

    // Instagram requires media
    expect(fn () => $service->validateForPlatforms($draft))->toThrow(DomainException::class);
});

it('uploads media, schedules post via Tebar, and supports cancelling schedule', function () {
    $user = User::factory()->create();
    $ig = SocialAccount::query()->create([
        'external_id' => '11111111-1111-4111-8111-111111111111',
        'platform' => 'instagram',
        'username' => 'andixilaptop',
        'status' => 'active',
    ]);

    $imagePath = UploadedFile::fake()->image('promo.jpg')->store('marketing-media', 'public');

    $content = app(MarketingContentService::class)->create([
        'title' => 'Promo ThinkPad Grade A+',
        'caption' => 'Ready ThinkPad T14 Gen 2 mulus bergaransi!',
        'hashtags' => '#andixilaptop #thinkpad',
        'status' => 'draft',
        'scheduled_at' => now()->addDay()->toIso8601String(),
        'social_account_ids' => [$ig->id],
        'media_files' => [
            [
                'file_path' => $imagePath,
                'original_name' => 'promo.jpg',
                'mime_type' => 'image/jpeg',
                'media_type' => 'image',
            ],
        ],
    ], $user);

    Http::fake([
        'https://api.tebar.app/v1/media/upload*' => Http::response([
            'id' => 'media-uuid-1',
            'type' => 'image',
            'status' => 'ready',
        ], 201),
        'https://api.tebar.app/v1/posts' => Http::response([
            'id' => 'post-uuid-1',
            'status' => 'scheduled',
            'targets' => [
                [
                    'id' => 'target-uuid-1',
                    'account_id' => '11111111-1111-4111-8111-111111111111',
                    'platform' => 'instagram',
                    'status' => 'pending',
                ],
            ],
        ], 201),
        'https://api.tebar.app/v1/posts/post-uuid-1' => Http::response([
            'id' => 'post-uuid-1',
            'status' => 'canceled',
        ], 200),
    ]);

    $pubService = app(MarketingPublicationService::class);
    $scheduled = $pubService->scheduleOrPublish($content, false, $user);

    expect($scheduled->status)->toBe(MarketingContentStatus::Scheduled)
        ->and($scheduled->tebar_post_id)->toBe('post-uuid-1')
        ->and($scheduled->publications)->toHaveCount(1)
        ->and($scheduled->publications->first()->status)->toBe(MarketingPublicationStatus::Submitted);

    $cancelled = $pubService->cancelSchedule($scheduled, $user);

    expect($cancelled->status)->toBe(MarketingContentStatus::Draft)
        ->and($cancelled->publication_status)->toBe(MarketingPublicationStatus::Cancelled);
});

it('handles failed publication, retries via Tebar, and processes signed webhook', function () {
    $user = User::factory()->create();
    $xAccount = SocialAccount::query()->create([
        'external_id' => 'acc-x-1',
        'platform' => 'x',
        'username' => 'andixi_id',
        'status' => 'active',
    ]);

    $content = app(MarketingContentService::class)->create([
        'title' => 'Flash Sale SSD NVMe',
        'caption' => 'Diskon SSD NVMe 512GB hari ini!',
        'status' => 'draft',
        'social_account_ids' => [$xAccount->id],
    ], $user);

    Http::fake([
        'https://api.tebar.app/v1/posts' => Http::response([
            'id' => 'post-uuid-2',
            'status' => 'failed',
            'targets' => [
                [
                    'id' => 'target-uuid-2',
                    'account_id' => 'acc-x-1',
                    'platform' => 'x',
                    'status' => 'failed',
                    'error_code' => 'rate_limited',
                    'error_message' => 'Rate limit exceeded',
                ],
            ],
        ], 201),
        'https://api.tebar.app/v1/posts/post-uuid-2/retry' => Http::response([
            'id' => 'post-uuid-2',
            'status' => 'publishing',
            'targets' => [
                [
                    'id' => 'target-uuid-2',
                    'account_id' => 'acc-x-1',
                    'platform' => 'x',
                    'status' => 'publishing',
                ],
            ],
        ], 200),
        'https://api.tebar.app/v1/posts/post-uuid-2' => Http::response([
            'id' => 'post-uuid-2',
            'status' => 'published',
            'targets' => [
                [
                    'id' => 'target-uuid-2',
                    'account_id' => 'acc-x-1',
                    'platform' => 'x',
                    'status' => 'published',
                    'platform_post_id' => '1890001234',
                    'permalink' => 'https://x.com/andixi_id/status/1890001234',
                    'published_at' => now()->toIso8601String(),
                ],
            ],
        ], 200),
    ]);

    $pubService = app(MarketingPublicationService::class);
    $failed = $pubService->scheduleOrPublish($content, true, $user);

    expect($failed->publication_status)->toBe(MarketingPublicationStatus::Failed)
        ->and($failed->last_error)->toContain('Rate limit exceeded');

    // Pre-check detects post is already published on Tebar and avoids duplicate retry
    $retried = $pubService->retryFailed($failed, $user);
    expect($retried->publication_status)->toBe(MarketingPublicationStatus::Success);

    // Invalid webhook signature rejected
    $payload = json_encode([
        'event' => 'post.published',
        'data' => ['post_id' => 'post-uuid-2'],
    ]);

    $this->postJson(route('webhooks.tebar'), json_decode($payload, true), [
        'X-Tebar-Signature' => 'sha256=invalid',
    ])->assertUnauthorized();

    // Valid webhook signature updates status and permalink
    $validSig = 'sha256='.hash_hmac('sha256', $payload, 'whsec_test_secret');
    $this->call('POST', route('webhooks.tebar'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_TEBAR_SIGNATURE' => $validSig,
    ], $payload)->assertOk();

    $synced = $content->fresh('publications');
    expect($synced->publication_status)->toBe(MarketingPublicationStatus::Success)
        ->and($synced->publications->first()->permalink)->toBe('https://x.com/andixi_id/status/1890001234');

    // Duplicate webhook is ignored idempotently
    $this->call('POST', route('webhooks.tebar'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_TEBAR_SIGNATURE' => $validSig,
    ], $payload)->assertOk()->assertJson(['status' => 'ok', 'duplicate' => true]);
});

it('tracks multi-platform publications independently with custom captions and media', function () {
    $user = User::factory()->create();
    $ig = SocialAccount::query()->create([
        'external_id' => 'acc-ig-multi',
        'platform' => 'instagram',
        'username' => 'andixi_ig',
        'status' => 'active',
    ]);
    $fb = SocialAccount::query()->create([
        'external_id' => 'acc-fb-multi',
        'platform' => 'facebook',
        'username' => 'andixi_fb',
        'status' => 'active',
    ]);

    $img1 = UploadedFile::fake()->image('ig.jpg')->store('marketing-media', 'public');
    $img2 = UploadedFile::fake()->image('fb.jpg')->store('marketing-media', 'public');

    $contentService = app(MarketingContentService::class);
    $content = $contentService->create([
        'title' => 'Tips Memilih Laptop Kuliah',
        'caption' => 'Caption global default',
        'hashtags' => '#laptop',
        'status' => 'draft',
        'media_files' => [
            ['file_path' => $img1, 'original_name' => 'ig.jpg', 'mime_type' => 'image/jpeg', 'media_type' => 'image'],
            ['file_path' => $img2, 'original_name' => 'fb.jpg', 'mime_type' => 'image/jpeg', 'media_type' => 'image'],
        ],
    ], $user);

    $mediaIds = $content->media->pluck('id')->all();

    $contentService->update($content, [
        'social_account_ids' => [$ig->id, $fb->id],
        'platform_configs' => [
            $ig->id => ['custom_caption' => 'Caption khusus IG', 'custom_hashtags' => '#ig', 'media_ids' => [$mediaIds[0]]],
            $fb->id => ['custom_caption' => 'Caption khusus FB', 'custom_hashtags' => '#fb', 'media_ids' => [$mediaIds[1]]],
        ],
    ], $user);

    Http::fake([
        'https://api.tebar.app/v1/media/upload*' => Http::sequence()
            ->push(['id' => 'tebar-media-1', 'type' => 'image', 'status' => 'ready'], 201)
            ->push(['id' => 'tebar-media-2', 'type' => 'image', 'status' => 'ready'], 201),
        'https://api.tebar.app/v1/posts' => Http::response([
            'id' => 'post-multi-1',
            'status' => 'partial',
            'targets' => [
                [
                    'id' => 't-ig',
                    'account_id' => 'acc-ig-multi',
                    'platform' => 'instagram',
                    'status' => 'published',
                    'platform_post_id' => 'ig-999',
                    'permalink' => 'https://instagram.com/p/ig-999',
                ],
                [
                    'id' => 't-fb',
                    'account_id' => 'acc-fb-multi',
                    'platform' => 'facebook',
                    'status' => 'failed',
                    'error_code' => 'token_expired',
                    'error_message' => 'Page token expired',
                ],
            ],
        ], 201),
    ]);

    $result = app(MarketingPublicationService::class)->scheduleOrPublish($content->fresh(), true, $user);

    $igPub = $result->publications->firstWhere('platform', 'instagram');
    $fbPub = $result->publications->firstWhere('platform', 'facebook');

    expect($igPub->status)->toBe(MarketingPublicationStatus::Success)
        ->and($igPub->permalink)->toBe('https://instagram.com/p/ig-999')
        ->and($fbPub->status)->toBe(MarketingPublicationStatus::Failed)
        ->and($fbPub->error_message)->toBe('Page token expired');
});

it('enforces kanban transition rules and persists card sort_order', function () {
    $user = User::factory()->create();
    $contentService = app(MarketingContentService::class);

    $first = $contentService->create(['title' => 'Ide 1', 'status' => 'idea'], $user);
    $second = $contentService->create(['title' => 'Ide 2', 'status' => 'idea'], $user);

    expect($first->sort_order)->toBe(0)
        ->and($second->sort_order)->toBe(1);

    // Reorder second before first
    $contentService->reorderAndMove($second, MarketingContentStatus::Idea, 0, $user);
    expect($second->fresh()->sort_order)->toBe(0)
        ->and($first->fresh()->sort_order)->toBe(1);

    // Cannot drag directly into Published
    expect(fn () => $contentService->reorderAndMove($first, MarketingContentStatus::Published, 0, $user))
        ->toThrow(DomainException::class);

    // Published content cannot be moved back manually
    $published = $contentService->create(['title' => 'Sudah Tayang', 'status' => 'published'], $user);
    expect(fn () => $contentService->reorderAndMove($published, MarketingContentStatus::Draft, 0, $user))
        ->toThrow(DomainException::class);
});
