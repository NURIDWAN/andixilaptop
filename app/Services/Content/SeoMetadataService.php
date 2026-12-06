<?php

namespace App\Services\Content;

use App\Models\Post;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SeoMetadataService
{
    private const SITE_NAME = 'Andixi Laptop';

    private const SITE_URL = 'https://andixilaptop.com';

    private const DEFAULT_IMAGE = '/images/seo-default.png';

    /**
     * Build safe, normalized SEO metadata for the current route.
     *
     * @return array<string, mixed>
     */
    public function defaults(Request $request): array
    {
        $routeName = $request->route()?->getName();
        $path = '/'.ltrim($request->path(), '/');
        $url = rtrim((string) config('app.canonical_url', self::SITE_URL), '/').$path;

        $metadata = match ($routeName) {
            'home' => [
                'title' => 'Service Laptop dan Toko Laptop Baru & Bekas | Andixi Laptop',
                'description' => 'Diagnosa cepat, perbaikan laptop, upgrade RAM dan SSD, serta pilihan laptop baru dan bekas Grade A+ bergaransi.',
                'url' => self::SITE_URL.'/',
                'h1' => 'Service & Toko Laptop Terpercaya',
                'jsonLd' => $this->homeSchemas(),
            ],
            'about' => [
                'title' => 'Tentang Andixi Laptop',
                'description' => 'Kenali Andixi Laptop, tim teknisi, standar pemeriksaan unit, dan layanan laptop yang tersedia untuk pelanggan.',
                'h1' => 'Tentang Andixi Laptop',
            ],
            'services' => [
                'title' => 'Layanan Service dan Upgrade Laptop',
                'description' => 'Lihat layanan perbaikan laptop, upgrade RAM dan SSD, perawatan, serta konsultasi teknisi Andixi Laptop.',
                'h1' => 'Layanan Service Laptop',
            ],
            'contact' => [
                'title' => 'Kontak dan Lokasi Workshop',
                'description' => 'Temukan alamat workshop, jam operasional, formulir konsultasi, booking service, dan kontak resmi Andixi Laptop.',
                'h1' => 'Kontak Andixi Laptop',
            ],
            'faq' => [
                'title' => 'FAQ dan Informasi Garansi',
                'description' => 'Temukan jawaban tentang pembelian, service, pengiriman, pembayaran, dan garansi produk Andixi Laptop.',
                'h1' => 'Pertanyaan yang Sering Diajukan',
            ],
            'catalog.index' => [
                'title' => 'Toko Online Laptop Baru dan Bekas',
                'description' => 'Jelajahi laptop baru dan bekas Grade A+ dengan pilihan spesifikasi, harga, kondisi, dan informasi garansi.',
                'h1' => 'Toko Online Laptop',
            ],
            'products.show' => [
                'title' => 'Detail Produk Laptop',
                'description' => 'Lihat spesifikasi, harga, kondisi, stok, dan informasi garansi produk laptop di Andixi Laptop.',
                'h1' => 'Detail Produk Laptop',
            ],
            'units.show' => [
                'title' => 'Detail Unit Laptop Bekas',
                'description' => 'Lihat kondisi, hasil pemeriksaan, spesifikasi, harga, dan garansi unit laptop bekas Andixi Laptop.',
                'h1' => 'Detail Unit Laptop',
            ],
            'blog.index' => [
                'title' => 'Artikel, Tips Service dan Panduan Laptop',
                'description' => 'Baca panduan membeli laptop, tips merawat perangkat, dan artikel service dari tim Andixi Laptop.',
                'h1' => 'Artikel dan Panduan Laptop',
            ],
            'blog.show' => [
                'title' => 'Artikel Laptop',
                'description' => 'Baca artikel dan panduan laptop dari Andixi Laptop.',
                'type' => 'article',
                'h1' => 'Artikel Laptop',
            ],
            'legal' => [
                'title' => 'Informasi dan Kebijakan Andixi Laptop',
                'description' => 'Baca informasi dan kebijakan resmi yang berlaku di Andixi Laptop.',
                'h1' => 'Informasi Andixi Laptop',
            ],
            'warranty.check' => [
                'title' => 'Cek Garansi Produk',
                'description' => 'Periksa masa berlaku garansi produk Andixi Laptop menggunakan nomor seri perangkat Anda.',
                'h1' => 'Cek Garansi Produk',
            ],
            'cart.index' => [
                'title' => 'Keranjang Belanja',
                'description' => 'Tinjau produk yang dipilih sebelum melanjutkan pemesanan.',
                'noindex' => true,
                'h1' => 'Keranjang Belanja',
            ],
            'checkout.index' => [
                'title' => 'Pengiriman dan Pembayaran',
                'description' => 'Lengkapi informasi pengiriman dan pembayaran pesanan Anda.',
                'noindex' => true,
                'h1' => 'Pengiriman dan Pembayaran',
            ],
            'compare.index' => [
                'title' => 'Bandingkan Spesifikasi Laptop',
                'description' => 'Bandingkan spesifikasi laptop pilihan Anda secara berdampingan.',
                'noindex' => true,
                'h1' => 'Bandingkan Laptop',
            ],
            'login' => [
                'title' => 'Masuk Akun Pelanggan',
                'description' => 'Masuk ke akun pelanggan Andixi Laptop.',
                'noindex' => true,
                'h1' => 'Masuk Akun Pelanggan',
            ],
            'register' => [
                'title' => 'Daftar Akun Pelanggan',
                'description' => 'Buat akun pelanggan untuk mengelola pesanan dan layanan Andixi Laptop.',
                'noindex' => true,
                'h1' => 'Daftar Akun Pelanggan',
            ],
            'account.dashboard' => [
                'title' => 'Dashboard Member',
                'description' => 'Kelola pesanan, garansi, booking service, dan profil akun Anda.',
                'noindex' => true,
                'h1' => 'Dashboard Member',
            ],
            'orders.show', 'orders.track' => [
                'title' => 'Informasi Pesanan',
                'description' => 'Informasi status pesanan Andixi Laptop.',
                'noindex' => true,
                'h1' => 'Informasi Pesanan',
            ],
            default => [
                'title' => self::SITE_NAME,
                'description' => 'Informasi produk, layanan, dan panduan laptop dari Andixi Laptop.',
                'url' => $url,
                'h1' => self::SITE_NAME,
            ],
        };

        $metadata['url'] ??= $url;

        if ($routeName === 'blog.index' && ($request->filled('search') || $request->filled('tag'))) {
            $metadata['noindex'] = true;
            $metadata['url'] = self::SITE_URL.'/blog';
        }

        return $this->build($metadata);
    }

    /**
     * @return array<string, mixed>
     */
    public function blogPost(Post $post): array
    {
        $siteUrl = rtrim((string) config('app.canonical_url', self::SITE_URL), '/');
        $url = $post->canonical_url ?: $siteUrl.'/blog/'.$post->slug;
        $image = $post->getFirstMediaUrl('open_graph') ?: $post->getFirstMediaUrl('featured_image') ?: null;
        $description = $post->seo_description ?: $post->excerpt ?: 'Baca artikel dan panduan laptop dari Andixi Laptop.';
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $description,
            'image' => $image ?: $siteUrl.'/images/seo-default.png',
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'author' => ['@type' => 'Person', 'name' => $post->author?->name ?: self::SITE_NAME],
            'publisher' => ['@type' => 'Organization', 'name' => self::SITE_NAME, 'logo' => ['@type' => 'ImageObject', 'url' => $siteUrl.'/images/brand-mark.png']],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
        ];
        $category = $post->categories->first();
        $breadcrumb = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $siteUrl.'/'], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Artikel', 'item' => $siteUrl.'/blog']];
        if ($category) {
            $breadcrumb[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $category->name, 'item' => $siteUrl.'/blog?kategori='.$category->slug];
        }
        $breadcrumb[] = ['@type' => 'ListItem', 'position' => count($breadcrumb) + 1, 'name' => $post->title, 'item' => $url];

        return $this->build([
            'title' => $post->seo_title ?: $post->title,
            'description' => $description,
            'image' => $image,
            'url' => $url,
            'type' => 'article',
            'noindex' => $post->noindex,
            'h1' => $post->title,
            'summary' => $description,
            'jsonLd' => [$schema, ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $breadcrumb]],
        ]);
    }

    public function product(Product $product): array
    {
        $siteUrl = rtrim((string) config('app.canonical_url', self::SITE_URL), '/');
        $url = $siteUrl.'/produk/'.$product->slug;
        $image = $product->getFirstMediaUrl('main_image') ?: null;

        return $this->build([
            'title' => $product->seo_title ?: $product->name,
            'description' => $product->seo_description ?: $product->short_description ?: 'Lihat spesifikasi dan harga laptop di Andixi Laptop.',
            'image' => $image,
            'url' => $url,
            'h1' => $product->name,
            'summary' => $product->short_description ?: $product->name,
            'jsonLd' => [['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name, 'description' => $product->short_description, 'image' => $image ?: $siteUrl.'/images/seo-default.png', 'url' => $url, 'brand' => $product->brand?->name ? ['@type' => 'Brand', 'name' => $product->brand->name] : null], ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $siteUrl.'/'], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Toko Laptop', 'item' => $siteUrl.'/toko'], ['@type' => 'ListItem', 'position' => 3, 'name' => $product->name, 'item' => $url]]]],
        ]);
    }

    public function homepage(string $description, ?string $image, string $h1, iterable $products = []): array
    {
        $siteUrl = rtrim((string) config('app.canonical_url', self::SITE_URL), '/');

        return $this->build([
            'title' => 'Service Laptop dan Toko Laptop Baru & Bekas | Andixi Laptop',
            'description' => $description,
            'url' => $siteUrl.'/',
            'image' => $image,
            'h1' => $h1,
            'summary' => $description,
            'jsonLd' => $this->homeSchemas($products),
        ]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    public function build(array $metadata): array
    {
        $rawTitle = trim((string) ($metadata['title'] ?? self::SITE_NAME));
        $suffix = ' | '.self::SITE_NAME;
        $titleLimit = 60 - mb_strlen($suffix);
        $title = $rawTitle === 'Service Laptop dan Toko Laptop Baru & Bekas | Andixi Laptop'
                    ? $rawTitle
                    : trim(mb_substr($rawTitle, 0, $titleLimit)).$suffix;

        $description = trim(preg_replace('/\s+/u', ' ', (string) ($metadata['description'] ?? '')) ?? '');
        $description = mb_substr($description, 0, 155);

        $baseUrl = rtrim((string) config('app.canonical_url', self::SITE_URL), '/');
        $url = $this->absoluteUrl((string) ($metadata['url'] ?? '/'), $baseUrl);
        $image = $this->absoluteUrl((string) ($metadata['image'] ?? self::DEFAULT_IMAGE), $baseUrl);

        return [
            'title' => $title,
            'description' => $description,
            'url' => $url,
            'image' => $image,
            'type' => (string) ($metadata['type'] ?? 'website'),
            'noindex' => (bool) ($metadata['noindex'] ?? false),
            'jsonLd' => array_values((array) ($metadata['jsonLd'] ?? [])),
            'h1' => trim((string) ($metadata['h1'] ?? $rawTitle)),
            'summary' => trim((string) ($metadata['summary'] ?? $description)),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function homeSchemas(iterable $products = []): array
    {
        $siteUrl = rtrim((string) config('app.canonical_url', self::SITE_URL), '/');
        $logo = $siteUrl.'/images/brand-mark.png';
        $productSchemas = [];

        foreach ($products as $product) {
            $productUrl = $siteUrl.'/produk/'.($product->slug ?? '');
            $image = $product->getFirstMediaUrl('main_image') ?: $siteUrl.'/images/seo-default.png';
            $productSchemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product->name,
                'description' => $product->short_description ?: $product->name,
                'image' => $image,
                'url' => $productUrl,
                'brand' => $product->brand?->name ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
                'offers' => [
                    '@type' => 'Offer',
                    'url' => $productUrl,
                    'priceCurrency' => 'IDR',
                    'price' => (string) $product->base_price,
                    'availability' => 'https://schema.org/'.(($product->units->isNotEmpty() || $product->variants->isNotEmpty()) ? 'InStock' : 'OutOfStock'),
                    'itemCondition' => 'https://schema.org/NewCondition',
                ],
            ];
        }

        return [
            [
                '@context' => 'https://schema.org',
                '@type' => 'LocalBusiness',
                '@id' => $siteUrl.'/#business',
                'name' => self::SITE_NAME,
                'url' => $siteUrl.'/',
                'logo' => $logo,
                'telephone' => '+62895360989862',
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => 'Jl. Pisangan Raya No.117, Cireundeu',
                    'addressLocality' => 'Ciputat Timur',
                    'addressRegion' => 'Banten',
                    'postalCode' => '15419',
                    'addressCountry' => 'ID',
                ],
                'openingHoursSpecification' => [[
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                    'opens' => '10:00',
                    'closes' => '22:00',
                ]],
                'sameAs' => ['https://www.instagram.com/andixilaptop', 'https://wa.me/62895360989862'],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => self::SITE_NAME,
                'url' => $siteUrl.'/',
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => $siteUrl.'/toko?search={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => self::SITE_NAME,
                'url' => $siteUrl.'/',
                'logo' => $logo,
            ],
            ...$productSchemas,
        ];
    }

    private function absoluteUrl(string $value, string $baseUrl): string
    {
        if (Str::startsWith($value, ['http://', 'https://'])) {
            return $value;
        }

        return $baseUrl.'/'.ltrim($value, '/');
    }
}
