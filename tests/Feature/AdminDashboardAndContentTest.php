<?php

use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('restricts Filament admin panel access to staff roles only (AD-01)', function () {
    $customer = User::factory()->create();
    $customer->assignRole(UserRole::Customer->value);

    $this->actingAs($customer)
        ->get('/admin')
        ->assertForbidden();

    $owner = User::query()->where('email', 'admin@andixilaptop.test')->firstOrFail();

    $this->actingAs($owner)
        ->get('/admin')
        ->assertOk();

    $this->actingAs($owner)
        ->get('/admin/store-settings')
        ->assertOk();

    foreach ([
        '/admin/products',
        '/admin/brands',
        '/admin/categories',
        '/admin/product-units',
        '/admin/reviews',
        '/admin/orders',
        '/admin/warranties',
        '/admin/warranty-claims',
        '/admin/vouchers',
        '/admin/promotions',
        '/admin/service-bookings',
        '/admin/posts',
        '/admin/post-categories',
        '/admin/post-tags',
        '/admin/pages',
        '/admin/faqs',
        '/admin/banners',
        '/admin/testimonials',
        '/admin/services',
        '/admin/contact-messages',
        '/admin/redirects',
        '/admin/public-content-settings',
        '/admin/users',
    ] as $route) {
        $this->actingAs($owner)->get($route)->assertOk();
    }
});

it('publishes scheduled blog posts and creates 301 redirect when slug changes (BL-03, BL-05)', function () {
    $author = User::query()->where('email', 'admin@andixilaptop.test')->firstOrFail();

    $post = Post::query()->create([
        'author_id' => $author->id,
        'title' => 'Panduan Laptop Gaming 2026',
        'slug' => 'panduan-laptop-gaming-2026',
        'content' => '<p>Konten panduan laptop gaming terbaik.</p>',
        'status' => PostStatus::Scheduled,
        'published_at' => now()->subMinute(),
    ]);

    $this->artisan('posts:publish-scheduled')->assertExitCode(0);
    expect($post->fresh()->status)->toBe(PostStatus::Published);

    $post->update(['slug' => 'panduan-laptop-gaming-terbaru']);

    $redirect = Redirect::query()->where('source_path', '/blog/panduan-laptop-gaming-2026')->first();
    expect($redirect)->not->toBeNull();
    expect($redirect->target_path)->toBe('/blog/panduan-laptop-gaming-terbaru');
    expect($redirect->status_code)->toBe(301);
});

it('enforces order authorization policies between customers', function () {
    $buyer = User::factory()->create();
    $other = User::factory()->create();

    $order = Order::query()->create([
        'order_number' => 'ANDX-POL-001',
        'user_id' => $buyer->id,
        'subtotal_amount' => 5000000,
        'grand_total' => 5000000,
    ]);

    expect($buyer->can('view', $order))->toBeTrue();
    expect($other->can('view', $order))->toBeFalse();
});
