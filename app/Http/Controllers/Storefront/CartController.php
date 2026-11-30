<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\AddToCartRequest;
use App\Http\Resources\Storefront\StorefrontProductResource;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Service;
use App\Services\Cart\CartService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function index(Request $request): Response
    {
        $cart = $this->cartService->resolveCart($request);
        $summary = $this->cartService->summarize($cart);

        $inCartIds = array_column($summary['items'], 'product_id');
        $crossSell = Product::query()
            ->with(['brand', 'category', 'spec', 'variants', 'units', 'media'])
            ->where('status', ProductStatus::Published->value)
            ->when($inCartIds !== [], fn ($q) => $q->whereNotIn('id', $inCartIds))
            ->orderByDesc('sales_count')
            ->limit(4)
            ->get();

        $cartAddon = Service::query()
            ->where('is_active', true)
            ->where('is_cart_addon', true)
            ->orderBy('sort_order')
            ->first(['id', 'title', 'addon_prompt']);

        return Inertia::render('Cart/Index', [
            'cart' => $summary,
            'crossSellProducts' => StorefrontProductResource::collection($crossSell)->resolve($request),
            'cartAddon' => $cartAddon ? [
                'id' => $cartAddon->id,
                'title' => $cartAddon->title,
                'addon_prompt' => $cartAddon->addon_prompt,
            ] : null,
        ]);
    }

    public function store(AddToCartRequest $request): RedirectResponse
    {
        $cart = $this->cartService->resolveCart($request, createIfMissing: true);
        if (! $cart) {
            return back()->with('error', 'Sesi keranjang tidak tersedia.');
        }

        try {
            $validated = $request->validated();
            $this->cartService->addItem(
                cart: $cart,
                productId: (int) $validated['product_id'],
                variantId: isset($validated['product_variant_id']) ? (int) $validated['product_variant_id'] : null,
                unitId: isset($validated['product_unit_id']) ? (int) $validated['product_unit_id'] : null,
                quantity: (int) ($validated['quantity'] ?? 1),
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout.index');
        }

        return back()->with('success', 'Produk ditambahkan ke keranjang.');
    }

    public function update(Request $request, CartItem $item): RedirectResponse
    {
        $cart = $this->cartService->resolveCart($request);
        if (! $cart) {
            return back()->with('error', 'Keranjang tidak ditemukan.');
        }

        $quantity = (int) $request->input('quantity', 1);

        try {
            $this->cartService->updateItemQuantity($cart, $item, $quantity);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back();
    }

    public function destroy(Request $request, CartItem $item): RedirectResponse
    {
        $cart = $this->cartService->resolveCart($request);
        if ($cart && $item->cart_id === $cart->id) {
            $item->delete();
        }

        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    public function applyVoucher(Request $request): RedirectResponse
    {
        $cart = $this->cartService->resolveCart($request);
        if (! $cart) {
            return back()->with('error', 'Keranjang kosong.');
        }

        try {
            $voucher = $this->cartService->applyVoucher($cart, (string) $request->input('code', ''));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Voucher {$voucher->code} berhasil diterapkan.");
    }

    public function removeVoucher(Request $request): RedirectResponse
    {
        $cart = $this->cartService->resolveCart($request);
        $cart?->update(['voucher_id' => null]);

        return back()->with('success', 'Voucher dihapus.');
    }
}
