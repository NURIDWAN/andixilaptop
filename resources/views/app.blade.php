<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        @php
            $faviconUrl = \App\Services\Content\PublicContentService::resolveAssetUrl((string) \App\Models\Setting::getValue('brand_favicon', ''), '');
        @endphp
        @if (filled($faviconUrl))
            <link rel="icon" href="{{ $faviconUrl }}" />
            <link rel="apple-touch-icon" href="{{ $faviconUrl }}" />
        @endif
        <link rel="preload" href="/fonts/blibli-0.woff2" as="font" type="font/woff2" crossorigin />
        <link rel="preload" href="/fonts/blibli-1.woff2" as="font" type="font/woff2" crossorigin />
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        @inertiaHead
    </head>
    <body class="bg-[#F7F8F9] text-[#19222A] antialiased">
        @inertia
    </body>
</html>
