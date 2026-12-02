<?php

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Service;
use App\Models\Setting;
use Database\Seeders\CatalogDemoSeeder;
use Database\Seeders\PublicContentSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SettingSeeder;

beforeEach(function () {
    $this->seed([
        RoleAndPermissionSeeder::class,
        SettingSeeder::class,
        CatalogDemoSeeder::class,
        PublicContentSeeder::class,
    ]);
});

it('renders all storefront company profile, catalog, blog, and SEO routes with 200 OK', function () {
    foreach ([
        '/',
        '/tentang-kami',
        '/layanan',
        '/kontak',
        '/faq',
        '/halaman/syarat-ketentuan',
        '/toko',
        '/produk/asus-vivobook-14-a1404',
        '/unit/lenovo-thinkpad-t14-gen2-unit-001',
        '/bandingkan',
        '/blog',
        '/blog/tips-memilih-laptop-kuliah-tahan-lama',
        '/keranjang',
        '/cek-garansi',
        '/lacak-pesanan',
        '/masuk',
        '/daftar',
        '/sitemap.xml',
        '/robots.txt',
    ] as $url) {
        $this->get($url)->assertOk();
    }
});

it('redirects discontinued products with 301 and keeps out-of-stock products online (SE-07)', function () {
    $brand = Brand::query()->firstOrFail();
    $category = Category::query()->firstOrFail();

    $discontinued = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Laptop Lama',
        'slug' => 'laptop-lama',
        'sku' => 'OLD-01',
        'stock_mode' => StockMode::Quantity,
        'condition' => ProductCondition::New,
        'status' => ProductStatus::Discontinued,
        'discontinued_redirect_url' => '/produk/asus-vivobook-14-a1404',
        'base_price' => 5000000,
    ]);

    $this->get("/produk/{$discontinued->slug}")
        ->assertStatus(301)
        ->assertRedirect('/produk/asus-vivobook-14-a1404');

    $outOfStock = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Laptop Habis',
        'slug' => 'laptop-habis',
        'sku' => 'OOS-01',
        'stock_mode' => StockMode::Quantity,
        'condition' => ProductCondition::New,
        'status' => ProductStatus::OutOfStock,
        'base_price' => 7000000,
    ]);

    $this->get("/produk/{$outOfStock->slug}")->assertOk();
});

it('adds product to cart and submits contact message cleanly', function () {
    $variant = ProductVariant::query()->firstOrFail();

    $this->post('/keranjang/items', [
        'product_id' => $variant->product_id,
        'product_variant_id' => $variant->id,
        'quantity' => 1,
    ])->assertRedirect();

    $this->get('/keranjang')->assertOk();

    $this->post('/kontak', [
        'name' => 'Andi',
        'phone' => '081234567890',
        'email' => 'andi@example.com',
        'subject' => 'Tanya Service Laptop',
        'service_method' => 'Pickup Kurir',
        'message' => 'Laptop saya mati total, apakah bisa dicek hari ini?',
    ])->assertRedirect();

    $this->assertDatabaseHas('contact_messages', [
        'name' => 'Andi',
        'subject' => 'Tanya Service Laptop',
        'service_method' => 'Pickup Kurir',
    ]);
});

it('serves dynamic banners, services, CMS content, and footer pages from admin data and saves service bookings', function () {
    Setting::setValue('cms_home_about_title', 'Judul Dinamis Dari Admin', 'cms', 'string');
    Banner::query()->where('position', 'home_hero')->update(['title' => 'Hero Dinamis Admin']);
    $service = Service::query()->firstOrFail();

    $homeHtml = $this->get('/')->assertOk()->getContent();
    expect($homeHtml)->toContain('Hero Dinamis Admin');
    expect($homeHtml)->toContain('Judul Dinamis Dari Admin');
    expect($homeHtml)->toContain('syarat-ketentuan');

    $servicesHtml = $this->get('/layanan')->assertOk()->getContent();
    expect($servicesHtml)->toContain($service->title);

    $this->post('/layanan/booking', [
        'service_id' => $service->id,
        'customer_name' => 'Budi Santoso',
        'customer_phone' => '081299988877',
        'customer_email' => 'budi@example.com',
        'device_brand_model' => 'MacBook Pro M1',
        'service_method' => 'workshop',
        'issue_description' => 'Baterai cepat drop dan butuh deep cleaning.',
    ])->assertRedirect();

    $this->assertDatabaseHas('service_bookings', [
        'service_id' => $service->id,
        'customer_name' => 'Budi Santoso',
        'device_brand_model' => 'MacBook Pro M1',
        'status' => 'pending',
    ]);
});

it('uses configured Google Maps embed link on Home and Contact pages', function () {
    $embedUrl = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3965.123!2d106.833!3d-6.3686';
    Setting::setValue('store_maps_embed_url', $embedUrl, 'store', 'string');

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('store.maps_embed_url', $embedUrl));

    $this->get('/kontak')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('store.maps_embed_url', $embedUrl));
});
