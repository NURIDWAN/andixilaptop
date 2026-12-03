<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PostStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $baseUrl = rtrim((string) config('app.canonical_url'), '/');
        $homeLastModified = collect([
            Banner::query()->where('is_active', true)->max('updated_at'),
            Category::query()->where('is_active', true)->max('updated_at'),
            Product::query()->where('status', ProductStatus::Published->value)->max('updated_at'),
            Post::query()->where('status', PostStatus::Published->value)->max('updated_at'),
            Service::query()->where('is_active', true)->max('updated_at'),
            Setting::query()->max('updated_at'),
        ])->filter()->max() ?? now();

        $sitemap = Sitemap::create()
            ->add(Url::create($baseUrl.'/')->setLastModificationDate(Carbon::parse($homeLastModified))->setPriority(1.0))
            ->add(Url::create($baseUrl.'/toko')->setPriority(0.9))
            ->add(Url::create($baseUrl.'/layanan')->setPriority(0.8))
            ->add(Url::create($baseUrl.'/tentang-kami')->setPriority(0.7))
            ->add(Url::create($baseUrl.'/kontak')->setPriority(0.7))
            ->add(Url::create($baseUrl.'/faq')->setPriority(0.7))
            ->add(Url::create($baseUrl.'/blog')->setPriority(0.8))
            ->add(Url::create($baseUrl.'/cek-garansi')->setPriority(0.6));

        Category::query()->where('is_active', true)->each(function (Category $cat) use ($sitemap, $baseUrl): void {
            $sitemap->add(
                Url::create($baseUrl.'/toko?'.http_build_query(['category' => $cat->slug]))
                    ->setLastModificationDate($cat->updated_at ?? now()),
            );
        });

        PostCategory::query()
            ->whereHas('posts', fn ($query) => $query
                ->where('status', PostStatus::Published->value)
                ->where('noindex', false))
            ->withMax(['posts' => fn ($query) => $query
                ->where('status', PostStatus::Published->value)
                ->where('noindex', false)], 'updated_at')
            ->each(function (PostCategory $category) use ($sitemap, $baseUrl): void {
                $sitemap->add(
                    Url::create($baseUrl.'/blog?'.http_build_query(['kategori' => $category->slug]))
                        ->setLastModificationDate(Carbon::parse($category->posts_max_updated_at ?? $category->updated_at ?? now()))
                        ->setPriority(0.7),
                );
            });

        Product::query()
            ->whereIn('status', [ProductStatus::Published->value, ProductStatus::OutOfStock->value])
            ->each(function (Product $product) use ($sitemap, $baseUrl): void {
                $sitemap->add(
                    Url::create($baseUrl."/produk/{$product->slug}")
                        ->setLastModificationDate($product->updated_at ?? now())
                        ->setPriority(0.8),
                );
            });

        Post::query()
            ->where('status', PostStatus::Published->value)
            ->where('noindex', false)
            ->each(function (Post $post) use ($sitemap, $baseUrl): void {
                $sitemap->add(
                    Url::create($baseUrl."/blog/{$post->slug}")
                        ->setLastModificationDate($post->updated_at ?? now())
                        ->setPriority(0.7),
                );
            });

        Page::query()->where('is_published', true)->each(function (Page $page) use ($sitemap, $baseUrl): void {
            $sitemap->add(
                Url::create($baseUrl."/halaman/{$page->slug}")
                    ->setLastModificationDate($page->updated_at ?? now()),
            );
        });

        return response($sitemap->render(), 200, ['Content-Type' => 'application/xml']);
    }

    public function llms(): Response
    {
        $baseUrl = rtrim((string) config('app.canonical_url'), '/');
        $content = implode("\n", [
            '# Andixi Laptop',
            '',
            'Andixi Laptop adalah toko dan workshop laptop di Ciputat Timur, Tangerang Selatan.',
            'Layanan utama: service laptop dan MacBook, upgrade RAM/SSD, laptop baru, serta laptop bekas Grade A+ bergaransi.',
            'Workshop buka setiap hari pukul 10.00–22.00 WIB.',
            '',
            '## Halaman utama',
            "- {$baseUrl}/",
            "- {$baseUrl}/layanan",
            "- {$baseUrl}/toko",
            "- {$baseUrl}/faq",
            "- {$baseUrl}/kontak",
        ]);

        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $sitemapUrl = rtrim((string) config('app.canonical_url'), '/').'/sitemap.xml';
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /keranjang',
            'Disallow: /checkout',
            'Disallow: /akun',
            'Disallow: /pesanan/',
            'Disallow: /lacak-pesanan',
            'Disallow: /bandingkan',
            'Disallow: /masuk',
            'Disallow: /daftar',
            'Disallow: /api/',
            'Disallow: /mcp',
            '',
            "Sitemap: {$sitemapUrl}",
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain']);
    }
}
