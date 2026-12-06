<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <link rel="canonical" href="{{ $seo['url'] }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:image" content="{{ $seo['image'] }}">
    @foreach ($seo['jsonLd'] as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
    @endforeach
    <style>
        body { margin: 0; color: #19222a; background: #f7f8f9; font: 18px/1.7 system-ui, sans-serif; }
        main { max-width: 760px; margin: 32px auto; padding: 24px; background: white; }
        h1 { line-height: 1.2; } img { max-width: 100%; height: auto; }
        table { border-collapse: collapse; } td, th { border: 1px solid #bbb; padding: 8px; }
        .status { color: #525b65; font-size: 14px; } a { color: #0759a6; }
    </style>
</head>
<body>
<main>
    <p class="status">Pratinjau artikel · {{ $status }}</p>
    <article>
        <h1>{{ $article['title'] }}</h1>
        <p>{{ $article['author']['name'] ?? '' }}</p>
        @if ($article['featured_image'])
            <img src="{{ $article['featured_image'] }}" alt="{{ $article['title'] }}">
        @endif
        {!! $article['content'] !!}
    </article>
</main>
</body>
</html>
