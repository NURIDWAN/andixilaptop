<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PostStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Http\Response;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $sitemap = Sitemap::create()
            ->add(Url::create('/')->setPriority(1.0))
            ->add(Url::create('/toko')->setPriority(0.9))
            ->add(Url::create('/layanan')->setPriority(0.8))
            ->add(Url::create('/tentang-kami')->setPriority(0.7))
            ->add(Url::create('/kontak')->setPriority(0.7))
            ->add(Url::create('/faq')->setPriority(0.7))
            ->add(Url::create('/blog')->setPriority(0.8))
            ->add(Url::create('/cek-garansi')->setPriority(0.6));

        Category::query()->where('is_active', true)->each(function (Category $cat) use ($sitemap): void {
            $sitemap->add(Url::create("/toko?category={$cat->slug}")->setLastModificationDate($cat->updated_at ?? now()));
        });

        Product::query()
            ->whereIn('status', [ProductStatus::Published->value, ProductStatus::OutOfStock->value])
            ->each(function (Product $product) use ($sitemap): void {
                $sitemap->add(
                    Url::create("/produk/{$product->slug}")
                        ->setLastModificationDate($product->updated_at ?? now())
                        ->setPriority(0.8),
                );
            });

        Post::query()
            ->where('status', PostStatus::Published->value)
            ->where('noindex', false)
            ->each(function (Post $post) use ($sitemap): void {
                $sitemap->add(
                    Url::create("/blog/{$post->slug}")
                        ->setLastModificationDate($post->updated_at ?? now())
                        ->setPriority(0.7),
                );
            });

        Page::query()->where('is_published', true)->each(function (Page $page) use ($sitemap): void {
            $sitemap->add(Url::create("/halaman/{$page->slug}")->setLastModificationDate($page->updated_at ?? now()));
        });

        return response($sitemap->render(), 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        $sitemapUrl = url('/sitemap.xml');
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /keranjang',
            'Disallow: /checkout',
            'Disallow: /akun',
            'Disallow: /pesanan',
            'Disallow: /lacak-pesanan',
            'Disallow: /api/',
            '',
            "Sitemap: {$sitemapUrl}",
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain']);
    }
}
