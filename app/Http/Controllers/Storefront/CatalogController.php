<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Enums\UnitStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\StorefrontProductResource;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Promotion;
use App\Models\Voucher;
use App\Services\Catalog\ProductFilterService;
use App\Services\Content\PublicContentService;
use App\Services\Content\SeoMetadataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function __construct(
        private readonly ProductFilterService $filterService,
        private readonly PublicContentService $contentService,
        private readonly SeoMetadataService $seoMetadata,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only([
            'search',
            'category',
            'brand',
            'condition',
            'min_price',
            'max_price',
            'processor_brand',
            'ram_gb',
            'storage_gb',
            'gpu_brand',
            'screen_size',
            'grade',
            'min_battery_health',
            'in_stock',
            'sort',
        ]);

        $products = $this->filterService
            ->buildQuery($filters)
            ->paginate(12)
            ->withQueryString();

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);

        $brands = Brand::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $activeVouchers = Voucher::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'))
            ->latest()
            ->take(4)
            ->get()
            ->map(static fn (Voucher $v): array => [
                'code' => strtoupper($v->code),
                'name' => $v->name,
                'discount_type' => $v->discount_type->value,
                'discount_value' => $v->discount_value,
                'min_order_amount' => $v->min_order_amount,
                'max_discount_amount' => $v->max_discount_amount,
                'ends_at_formatted' => $v->ends_at?->translatedFormat('d M Y'),
                'remaining_quota' => $v->usage_limit ? max(0, $v->usage_limit - $v->used_count) : null,
            ])
            ->values()
            ->all();

        $activeVoucher = $activeVouchers[0] ?? null;

        $activeFlashSale = Promotion::query()
            ->with(['products.brand', 'products.category', 'products.spec', 'products.variants', 'products.units', 'products.media'])
            ->where('is_active', true)
            ->where('type', 'flash_sale')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->first();

        $heroBannerModel = Banner::query()
            ->with('media')
            ->where('is_active', true)
            ->where('position', 'store_hero')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort_order')
            ->first();

        return Inertia::render('Catalog/Index', [
            'products' => [
                'data' => StorefrontProductResource::collection($products->items())->resolve($request),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
                'links' => $products->linkCollection()->toArray(),
            ],
            'filters' => $filters,
            'categories' => $categories,
            'brands' => $brands,
            'activeVoucher' => $activeVoucher,
            'activeVouchers' => $activeVouchers,
            'flashSale' => $activeFlashSale ? [
                'name' => $activeFlashSale->name,
                'ends_at' => $activeFlashSale->ends_at?->toIso8601String(),
                'products' => StorefrontProductResource::collection($activeFlashSale->products)->resolve($request),
            ] : null,
            'heroBanner' => $heroBannerModel ? [
                'id' => $heroBannerModel->id,
                'badge' => $heroBannerModel->badge,
                'title' => $heroBannerModel->title,
                'subtitle' => $heroBannerModel->subtitle,
                'cta_label' => $heroBannerModel->cta_label,
                'cta_url' => $heroBannerModel->cta_url,
                'secondary_cta_label' => $heroBannerModel->secondary_cta_label,
                'secondary_cta_url' => $heroBannerModel->secondary_cta_url,
                'trust_text' => $heroBannerModel->trust_text,
                'image_url' => $heroBannerModel->resolveImageUrl(),
            ] : null,
            'cms' => $this->contentService->catalog(),
            'seo' => $this->seoMetadata->defaults($request),
        ]);
    }

    public function show(Request $request, string $slug): Response|RedirectResponse
    {
        $product = Product::query()
            ->with([
                'brand',
                'category',
                'spec',
                'variants' => fn ($q) => $q->where('is_active', true),
                'units' => fn ($q) => $q->where('status', UnitStatus::Available->value)->with('latestQcResult'),
                'reviews' => fn ($q) => $q->where('is_approved', true)->with('user:id,name')->latest(),
                'media',
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        if ($product->status === ProductStatus::Discontinued && filled($product->discontinued_redirect_url)) {
            return redirect()->to($product->discontinued_redirect_url, 301);
        }

        $curatedRelated = $product->relatedProducts()
            ->with(['brand', 'category', 'spec', 'variants', 'units', 'media'])
            ->where('status', ProductStatus::Published->value)
            ->limit(4)
            ->get();

        $needed = 4 - $curatedRelated->count();
        $fallbackRelated = $needed > 0
            ? Product::query()
                ->with(['brand', 'category', 'spec', 'variants', 'units', 'media'])
                ->where('id', '!=', $product->id)
                ->whereNotIn('id', $curatedRelated->pluck('id'))
                ->where('status', ProductStatus::Published->value)
                ->where(function ($q) use ($product): void {
                    $q->where('category_id', $product->category_id)
                        ->orWhere('brand_id', $product->brand_id);
                })
                ->limit($needed)
                ->get()
            : collect();

        $relatedProducts = $curatedRelated->concat($fallbackRelated);

        $reviews = $product->reviews->map(static fn ($r): array => [
            'id' => $r->id,
            'author_name' => $r->user?->name ?? 'Pembeli Terverifikasi',
            'rating' => $r->rating,
            'title' => $r->title,
            'body' => $r->body,
            'created_at' => $r->created_at?->translatedFormat('d M Y'),
        ])->values()->all();

        $isWishlisted = $request->user()
            ? $request->user()->wishlists()->where('product_id', $product->id)->exists()
            : false;

        return Inertia::render('Catalog/ProductShow', [
            'product' => (new StorefrontProductResource($product))->resolve($request),
            'relatedProducts' => StorefrontProductResource::collection($relatedProducts)->resolve($request),
            'reviews' => $reviews,
            'isWishlisted' => $isWishlisted,
            'seo' => $this->seoMetadata->product($product),
        ]);
    }

    public function showUnit(Request $request, string $slug): Response
    {
        $unit = ProductUnit::query()
            ->with(['product.brand', 'product.category', 'product.spec', 'product.media', 'latestQcResult', 'media'])
            ->where('slug', $slug)
            ->firstOrFail();

        $product = $unit->product;
        $similarUnits = ProductUnit::query()
            ->with(['product.brand', 'product.category', 'media'])
            ->where('id', '!=', $unit->id)
            ->where('status', UnitStatus::Available->value)
            ->limit(4)
            ->get();

        return Inertia::render('Catalog/UnitShow', [
            'unit' => [
                'id' => $unit->id,
                'unit_code' => $unit->unit_code,
                'slug' => $unit->slug,
                'grade' => $unit->grade->value,
                'grade_label' => $unit->grade->getLabel(),
                'battery_health_percent' => $unit->battery_health_percent,
                'battery_cycle_count' => $unit->battery_cycle_count,
                'accessories_included' => $unit->accessories_included ?? [],
                'minus_notes' => $unit->minus_notes,
                'spec_overrides' => $unit->spec_overrides ?? [],
                'selling_price' => $unit->selling_price,
                'weight_grams' => $unit->weight_grams,
                'warranty_duration_months' => $unit->warranty_duration_months,
                'status' => $unit->status->value,
                'status_label' => $unit->status->getLabel(),
                'qc_passed' => $unit->hasPassedQc(),
                'photos' => $unit->getMedia('photos')->map(fn ($m): string => $m->getUrl())->values()->all(),
                'latest_qc' => $unit->latestQcResult ? [
                    'checklist' => $unit->latestQcResult->checklist,
                    'passed' => $unit->latestQcResult->passed,
                    'notes' => $unit->latestQcResult->notes,
                    'checked_at' => $unit->latestQcResult->checked_at?->translatedFormat('d M Y'),
                ] : null,
            ],
            'product' => (new StorefrontProductResource($product))->resolve($request),
            'similarUnits' => $similarUnits->map(static fn (ProductUnit $u): array => [
                'id' => $u->id,
                'unit_code' => $u->unit_code,
                'slug' => $u->slug,
                'product_name' => $u->product->name,
                'grade_label' => $u->grade->getLabel(),
                'selling_price' => $u->selling_price,
                'battery_health_percent' => $u->battery_health_percent,
                'photo' => $u->getFirstMediaUrl('photos') ?: $u->product->getFirstMediaUrl('images') ?: null,
            ])->all(),
        ]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json(['items' => []]);
        }

        $items = Product::query()
            ->with(['brand:id,name', 'spec:id,product_id,processor_model'])
            ->where('status', ProductStatus::Published->value)
            ->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%");
            })
            ->limit(6)
            ->get(['id', 'brand_id', 'name', 'slug', 'base_price'])
            ->map(static fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'brand' => $p->brand?->name,
                'processor' => $p->spec?->processor_model,
                'price' => $p->base_price,
            ]);

        return response()->json(['items' => $items]);
    }

    public function compare(Request $request): Response
    {
        $ids = array_slice(
            array_values(array_unique(array_map('intval', (array) $request->session()->get('compare_product_ids', [])))),
            0,
            4,
        );

        $products = $ids === []
            ? collect()
            : Product::query()
                ->with(['brand', 'category', 'spec', 'variants', 'units', 'media'])
                ->whereIn('id', $ids)
                ->get();

        return Inertia::render('Catalog/Compare', [
            'products' => StorefrontProductResource::collection($products)->resolve($request),
        ]);
    }

    public function toggleCompare(Request $request): RedirectResponse
    {
        $productId = (int) $request->input('product_id');
        $ids = array_values(array_map('intval', (array) $request->session()->get('compare_product_ids', [])));

        if (in_array($productId, $ids, true)) {
            $ids = array_values(array_filter($ids, static fn (int $id): bool => $id !== $productId));
            $message = 'Produk dihapus dari daftar perbandingan.';
        } else {
            if (count($ids) >= 4) {
                return back()->with('error', 'Maksimal membandingkan 4 produk sekaligus.');
            }
            $ids[] = $productId;
            $message = 'Produk ditambahkan ke daftar perbandingan.';
        }

        $request->session()->put('compare_product_ids', $ids);

        return back()->with('success', $message);
    }
}
