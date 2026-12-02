@php
    $seo = $page['props']['seo'] ?? [];
    $seo = array_merge([
        'title' => 'Andixi Laptop',
        'description' => 'Informasi produk, layanan, dan panduan laptop dari Andixi Laptop.',
        'url' => config('app.canonical_url', 'https://andixilaptop.com').'/',
        'image' => config('app.canonical_url', 'https://andixilaptop.com').'/images/seo-default.png',
        'type' => 'website',
        'noindex' => false,
        'jsonLd' => [],
        'h1' => 'Andixi Laptop',
        'summary' => 'Informasi produk, layanan, dan panduan laptop dari Andixi Laptop.',
    ], is_array($seo) ? $seo : []);
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title inertia>{{ $seo['title'] }}</title>
        <meta name="description" content="{{ $seo['description'] }}" inertia />
        <link rel="canonical" href="{{ $seo['url'] }}" inertia />
        <meta property="og:title" content="{{ $seo['title'] }}" inertia />
        <meta property="og:description" content="{{ $seo['description'] }}" inertia />
        <meta property="og:image" content="{{ $seo['image'] }}" inertia />
        <meta property="og:url" content="{{ $seo['url'] }}" inertia />
        <meta property="og:type" content="{{ $seo['type'] }}" inertia />
        <meta property="og:site_name" content="Andixi Laptop" inertia />
        <meta name="twitter:card" content="summary_large_image" inertia />
        <meta name="twitter:title" content="{{ $seo['title'] }}" inertia />
        <meta name="twitter:description" content="{{ $seo['description'] }}" inertia />
        <meta name="twitter:image" content="{{ $seo['image'] }}" inertia />
        @if ($seo['noindex'])
            <meta name="robots" content="noindex,nofollow" inertia />
        @endif
        @foreach ($seo['jsonLd'] as $schema)
            <script type="application/ld+json" inertia>@json($schema)</script>
        @endforeach
        <link rel="icon" href="/favicon.ico" sizes="any" />
        <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png" />
        <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png" />
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
        <link rel="manifest" href="/site.webmanifest" />
        @php
            $faviconUrl = \App\Services\Content\PublicContentService::resolveAssetUrl((string) \App\Models\Setting::getValue('brand_favicon', ''), '');
        @endphp
        @if (filled($faviconUrl))
            <link rel="icon" href="{{ $faviconUrl }}" />
        @endif
        <link rel="preload" href="/fonts/blibli-0.woff2" as="font" type="font/woff2" crossorigin />
        <link rel="preload" href="/fonts/blibli-1.woff2" as="font" type="font/woff2" crossorigin />
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
    </head>
    <body class="bg-[#F7F8F9] text-[#19222A] antialiased">
        <noscript>
            <main>
                <h1>{{ $seo['h1'] }}</h1>
                <p>{{ $seo['summary'] }}</p>
            </main>
        </noscript>
        @inertia
    </body>
</html>
