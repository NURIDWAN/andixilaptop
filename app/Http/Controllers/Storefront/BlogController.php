<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\StorefrontPostResource;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Redirect;
use App\Services\Content\PublicContentService;
use App\Services\Content\SeoMetadataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BlogController extends Controller
{
    public function __construct(
        private readonly PublicContentService $contentService,
        private readonly SeoMetadataService $seoMetadata,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $categorySlug = trim((string) $request->query('kategori', ''));
        $tagSlug = trim((string) $request->query('tag', ''));

        $baseQuery = Post::query()
            ->with(['author', 'categories', 'tags', 'media'])
            ->where('status', PostStatus::Published->value);

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        if ($categorySlug !== '') {
            $baseQuery->whereHas('categories', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($tagSlug !== '') {
            $baseQuery->whereHas('tags', fn ($q) => $q->where('slug', $tagSlug));
        }

        $stickyPost = (clone $baseQuery)
            ->where('is_sticky', true)
            ->orderByDesc('published_at')
            ->first();

        $posts = (clone $baseQuery)
            ->when($stickyPost, fn ($q) => $q->where('id', '!=', $stickyPost->id))
            ->orderByDesc('published_at')
            ->paginate(9)
            ->withQueryString();

        $categories = PostCategory::query()
            ->with(['children' => fn ($query) => $query->orderBy('name')->select(['id', 'parent_id', 'name', 'slug'])])
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'slug']);

        return Inertia::render('Blog/Index', [
            'stickyPost' => $stickyPost ? (new StorefrontPostResource($stickyPost))->resolve($request) : null,
            'posts' => [
                'data' => StorefrontPostResource::collection($posts->items())->resolve($request),
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'links' => $posts->linkCollection()->toArray(),
            ],
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'kategori' => $categorySlug,
                'tag' => $tagSlug,
            ],
            'cms' => $this->contentService->blog(),
            'seo' => $this->seoMetadata->defaults($request),
        ]);
    }

    public function show(Request $request, string $slug): Response|RedirectResponse
    {
        $redirect = Redirect::query()
            ->where('source_path', '/blog/'.$slug)
            ->where('is_active', true)
            ->first();

        if ($redirect) {
            $redirect->increment('hits');

            return redirect()->to($redirect->target_path, $redirect->status_code ?: 301);
        }

        $post = Post::query()
            ->with([
                'author',
                'categories',
                'tags',
                'products.brand',
                'products.category',
                'products.variants',
                'products.units',
                'products.media',
                'media',
            ])
            ->where('slug', $slug)
            ->where('status', PostStatus::Published->value)
            ->firstOrFail();

        $relatedPosts = Post::query()
            ->with(['author', 'categories', 'media'])
            ->where('id', '!=', $post->id)
            ->where('status', PostStatus::Published->value)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return Inertia::render('Blog/Show', [
            'post' => (new StorefrontPostResource($post))->resolve($request),
            'relatedPosts' => StorefrontPostResource::collection($relatedPosts)->resolve($request),
            'seo' => $this->seoMetadata->blogPost($post),
        ]);
    }
}
