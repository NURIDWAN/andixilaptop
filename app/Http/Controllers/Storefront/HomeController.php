<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PostStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\StorefrontPostResource;
use App\Http\Resources\Storefront\StorefrontProductResource;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Models\Service;
use App\Services\Content\PublicContentService;
use App\Services\GooglePlacesService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request, PublicContentService $contentService, GooglePlacesService $googlePlacesService): Response
    {
        $featuredProducts = Product::query()
            ->with(['brand', 'category', 'spec', 'variants', 'units', 'reviews', 'media'])
            ->where('status', ProductStatus::Published->value)
            ->orderByDesc('is_featured')
            ->orderByDesc('sales_count')
            ->limit(4)
            ->get();

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->limit(8)
            ->get(['id', 'name', 'slug', 'description']);

        $googleReviews = $googlePlacesService->getPlaceReviews((string) config('services.google_places.place_id'));
        $testimonials = $googleReviews['reviews'];

        $activeBanners = Banner::query()
            ->with('media')
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (Banner $banner): array => [
                'id' => $banner->id,
                'position' => $banner->position,
                'badge' => $banner->badge,
                'title' => $banner->title,
                'subtitle' => $banner->subtitle,
                'cta_label' => $banner->cta_label,
                'cta_url' => $banner->cta_url,
                'secondary_cta_label' => $banner->secondary_cta_label,
                'secondary_cta_url' => $banner->secondary_cta_url,
                'trust_text' => $banner->trust_text,
                'image_url' => $banner->resolveImageUrl(),
            ]);

        $heroBanner = $activeBanners->firstWhere('position', 'home_hero')
            ?? $activeBanners->firstWhere('position', 'hero');
        $ctaBanner = $activeBanners->firstWhere('position', 'home_cta');

        $featuredServices = Service::query()
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->limit(4)
            ->get()
            ->map(static fn (Service $service): array => [
                'id' => $service->id,
                'title' => $service->title,
                'slug' => $service->slug,
                'category' => $service->category,
                'description' => $service->description,
                'price_label' => $service->displayPrice(),
            ])
            ->values()
            ->all();

        $latestPosts = Post::query()
            ->with(['author', 'categories', 'media'])
            ->where('status', PostStatus::Published->value)
            ->orderByDesc('is_sticky')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        return Inertia::render('Home', [
            'featuredProducts' => StorefrontProductResource::collection($featuredProducts)->resolve($request),
            'categories' => $categories,
            'testimonials' => $testimonials,
            'googleReviewsSummary' => [
                'rating' => $googleReviews['rating'],
                'user_rating_count' => $googleReviews['user_rating_count'],
            ],
            'heroBanner' => $heroBanner,
            'ctaBanner' => $ctaBanner,
            'featuredServices' => $featuredServices,
            'latestPosts' => StorefrontPostResource::collection($latestPosts)->resolve($request),
            'cms' => $contentService->home(),
        ]);
    }
}
