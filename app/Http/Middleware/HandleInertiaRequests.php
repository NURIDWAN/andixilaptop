<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Page;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Content\PublicContentService;
use App\Services\Content\SeoMetadataService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $cartCount = 0;

        if ($user) {
            $cart = Cart::query()->where('user_id', $user->id)->first();
        } elseif ($request->hasSession()) {
            $cart = Cart::query()->where('session_id', $request->session()->getId())->first();
        } else {
            $cart = null;
        }

        if ($cart) {
            $cartCount = (int) $cart->items()->sum('quantity');
        }

        $compareIds = $request->hasSession()
            ? array_values(array_map('intval', (array) $request->session()->get('compare_product_ids', [])))
            : [];

        $footerPages = Page::query()
            ->where('is_published', true)
            ->where('show_in_footer', true)
            ->orderBy('id')
            ->get(['id', 'title', 'slug'])
            ->map(static fn (Page $page): array => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
            ])
            ->all();

        $footerServices = Service::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->limit(4)
            ->get(['id', 'title', 'slug'])
            ->map(static fn (Service $service): array => [
                'id' => $service->id,
                'title' => $service->title,
                'slug' => $service->slug,
            ])
            ->all();

        $headerCategories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->limit(3)
            ->get(['id', 'name', 'slug'])
            ->map(static fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ])
            ->all();

        $defaultAddress = $user
            ? $user->addresses()->orderByDesc('is_default')->latest('id')->first()
            : null;

        return [
            ...parent::share($request),
            'seo' => app(SeoMetadataService::class)->defaults($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar_url' => $user->avatar_url,
                    'roles' => $user->getRoleNames()->values()->all(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                    'is_staff' => $user->isStaff(),
                    'is_member' => $user->hasRole(UserRole::Member->value),
                    'default_address' => $defaultAddress ? [
                        'id' => $defaultAddress->id,
                        'label' => $defaultAddress->label,
                        'recipient_name' => $defaultAddress->recipient_name,
                        'phone' => $defaultAddress->phone,
                        'province_name' => $defaultAddress->province_name,
                        'city_name' => $defaultAddress->city_name,
                        'district_name' => $defaultAddress->district_name,
                        'postal_code' => $defaultAddress->postal_code,
                        'rajaongkir_destination_id' => $defaultAddress->rajaongkir_destination_id,
                        'address_line' => $defaultAddress->address_line,
                    ] : null,
                ] : null,
            ],
            'store' => [
                'name' => (string) Setting::getValue('store_name', 'Andixi Laptop'),
                'logo_url' => PublicContentService::resolveAssetUrl((string) Setting::getValue('brand_logo', ''), '') ?: null,
                'favicon_url' => PublicContentService::resolveAssetUrl((string) Setting::getValue('brand_favicon', ''), '') ?: null,
                'tagline' => (string) Setting::getValue('store_tagline', 'Service & Grade A+ Store'),
                'phone' => (string) Setting::getValue('store_phone', '0812-8021-5558'),
                'whatsapp' => (string) Setting::getValue('store_whatsapp', '6281280215558'),
                'email' => (string) Setting::getValue('store_email', 'halo@andixilaptop.id'),
                'address' => (string) Setting::getValue('store_address', 'Rukan Margonda Raya, Depok'),
                'opening_hours' => (string) Setting::getValue('store_opening_hours', 'Senin–Minggu 09.30–19.30 WIB'),
                'latitude' => (string) Setting::getValue('store_latitude', '-6.3686'),
                'longitude' => (string) Setting::getValue('store_longitude', '106.8330'),
                'maps_embed_url' => (string) Setting::getValue('store_maps_embed_url', ''),
                'announcement' => (string) Setting::getValue('store_announcement', 'Garansi Unit Grade A+ & Resmi · Bisa Ambil di Workshop atau Kirim Seluruh Indonesia'),
                'footer_description' => (string) Setting::getValue('store_footer_description', ''),
                'socials' => [
                    'instagram' => (string) Setting::getValue('social_instagram', ''),
                    'tiktok' => (string) Setting::getValue('social_tiktok', ''),
                    'youtube' => (string) Setting::getValue('social_youtube', ''),
                ],
            ],
            'footerPages' => $footerPages,
            'footerServices' => $footerServices,
            'headerCategories' => $headerCategories,
            'cartCount' => $cartCount,
            'compareIds' => $compareIds,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
