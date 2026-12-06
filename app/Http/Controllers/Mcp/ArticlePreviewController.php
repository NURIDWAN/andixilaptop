<?php

namespace App\Http\Controllers\Mcp;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArticlePreviewRequest;
use App\Http\Resources\Storefront\StorefrontPostResource;
use App\Models\Post;
use App\Services\Content\SeoMetadataService;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class ArticlePreviewController extends Controller
{
    public function __invoke(ArticlePreviewRequest $request, Post $post, SeoMetadataService $metadata): Response
    {
        $post->load(['author', 'categories', 'tags', 'media']);
        $data = (new StorefrontPostResource($post))->resolve($request);
        $data['content'] = Str::sanitizeHtml((string) $data['content']);

        return response()->view('mcp.article-preview', [
            'article' => $data, 'status' => $post->status->getLabel(),
            'seo' => $metadata->blogPost($post),
        ])->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
