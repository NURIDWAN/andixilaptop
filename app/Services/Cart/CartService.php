<?php

namespace App\Services\Cart;

use App\Enums\StockMode;
use App\Enums\UnitStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartService
{
    public function resolveCart(Request $request, bool $createIfMissing = false): ?Cart
    {
        $user = $request->user();
        $sessionId = $request->hasSession() ? $request->session()->getId() : null;

        if ($user) {
            $cart = Cart::query()->where('user_id', $user->id)->first();
            if (! $cart && $createIfMissing) {
                $cart = Cart::query()->create(['user_id' => $user->id]);
            }

            return $cart;
        }

        if (! $sessionId) {
            return null;
        }

        $cart = Cart::query()->where('session_id', $sessionId)->first();
        if (! $cart && $createIfMissing) {
            $cart = Cart::query()->create(['session_id' => $sessionId]);
        }

        return $cart;
    }

    public function mergeSessionCartIntoUser(string $sessionId, User $user): void
    {
        $guestCart = Cart::query()->with('items')->where('session_id', $sessionId)->first();
        if (! $guestCart) {
            return;
        }

        DB::transaction(function () use ($guestCart, $user): void {
            $userCart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

            foreach ($guestCart->items as $guestItem) {
                $existing = $userCart->items()
                    ->where('product_id', $guestItem->product_id)
                    ->where('product_variant_id', $guestItem->product_variant_id)
                    ->where('product_unit_id', $guestItem->product_unit_id)
                    ->first();

                if ($existing) {
                    if ($guestItem->product_unit_id === null) {
                        $existing->increment('quantity', $guestItem->quantity);
                    }
                } else {
                    $userCart->items()->create([
                        'product_id' => $guestItem->product_id,
                        'product_variant_id' => $guestItem->product_variant_id,
                        'product_unit_id' => $guestItem->product_unit_id,
                        'quantity' => $guestItem->quantity,
                    ]);
                }
            }

            if ($guestCart->voucher_id && ! $userCart->voucher_id) {
                $userCart->update(['voucher_id' => $guestCart->voucher_id]);
            }

            $guestCart->delete();
        });
    }

    public function addItem(
        Cart $cart,
        int $productId,
        ?int $variantId = null,
        ?int $unitId = null,
        int $quantity = 1,
    ): CartItem {
        $product = Product::query()->findOrFail($productId);

        if ($product->stock_mode === StockMode::PerUnit) {
            if (! $unitId) {
                throw new DomainException('Silakan pilih unit yang tersedia.');
            }

            $unit = ProductUnit::query()
                ->where('product_id', $product->id)
                ->findOrFail($unitId);

            if ($unit->status !== UnitStatus::Available || ! $unit->hasPassedQc()) {
                throw new DomainException('Unit tidak tersedia untuk dibeli.');
            }

            $existing = $cart->items()->where('product_unit_id', $unit->id)->first();
            if ($existing) {
                return $existing;
            }

            return $cart->items()->create([
                'product_id' => $product->id,
                'product_variant_id' => null,
                'product_unit_id' => $unit->id,
                'quantity' => 1,
            ]);
        }

        if (! $variantId) {
            $variant = $product->variants()->where('is_active', true)->orderBy('price')->first();
        } else {
            $variant = ProductVariant::query()
                ->where('product_id', $product->id)
                ->where('is_active', true)
                ->findOrFail($variantId);
        }

        if (! $variant || $variant->stock_qty < 1) {
            throw new DomainException('Stok varian produk habis.');
        }

        $existing = $cart->items()->where('product_variant_id', $variant->id)->first();
        $targetQty = ($existing?->quantity ?? 0) + max(1, $quantity);
        if ($targetQty > $variant->stock_qty) {
            throw new DomainException("Stok tersisa hanya {$variant->stock_qty} unit.");
        }

        if ($existing) {
            $existing->update(['quantity' => $targetQty]);

            return $existing;
        }

        return $cart->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_unit_id' => null,
            'quantity' => max(1, $quantity),
        ]);
    }

    public function updateItemQuantity(Cart $cart, CartItem $item, int $quantity): void
    {
        if ($item->cart_id !== $cart->id) {
            throw new DomainException('Item keranjang tidak ditemukan.');
        }

        if ($quantity <= 0) {
            $item->delete();

            return;
        }

        if ($item->product_unit_id !== null) {
            $item->update(['quantity' => 1]);

            return;
        }

        $variant = $item->variant;
        if (! $variant || $quantity > $variant->stock_qty) {
            throw new DomainException('Jumlah melebihi stok tersedia.');
        }

        $item->update(['quantity' => $quantity]);
    }

    public function applyVoucher(Cart $cart, string $code): Voucher
    {
        $summary = $this->summarize($cart);
        $normalized = strtoupper(trim($code));
        $voucher = Voucher::query()->where('code', $normalized)->first();

        if (! $voucher || ! $voucher->isValidForAmount($summary['subtotal'])) {
            throw new DomainException("Voucher {$normalized} tidak valid atau belum memenuhi minimal belanja.");
        }

        $cart->update(['voucher_id' => $voucher->id]);

        return $voucher;
    }

    /**
     * @return array{
     *   items: list<array<string, mixed>>,
     *   subtotal: int,
     *   compare_savings: int,
     *   discount_amount: int,
     *   voucher: ?array<string, mixed>,
     *   total_weight_grams: int,
     *   laptop_subtotal: int,
     *   total_after_discount: int,
     * }
     */
    public function summarize(?Cart $cart): array
    {
        if (! $cart) {
            return [
                'items' => [],
                'subtotal' => 0,
                'compare_savings' => 0,
                'discount_amount' => 0,
                'voucher' => null,
                'total_weight_grams' => 0,
                'laptop_subtotal' => 0,
                'total_after_discount' => 0,
            ];
        }

        $cart->loadMissing([
            'voucher',
            'items.product.brand',
            'items.product.media',
            'items.variant',
            'items.unit',
        ]);

        $items = [];
        $subtotal = 0;
        $compareSavings = 0;
        $totalWeight = 0;
        $laptopSubtotal = 0;

        foreach ($cart->items as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }

            if ($item->unit) {
                $unitPrice = $item->unit->selling_price;
                $comparePrice = $product->compare_at_price;
                $weightGrams = $item->unit->weight_grams;
                $maxQty = 1;
                $variantLabel = "Unit {$item->unit->unit_code} · Grade ".strtoupper($item->unit->grade->value);
                $available = $item->unit->status === UnitStatus::Available;
            } elseif ($item->variant) {
                $unitPrice = $item->variant->price;
                $comparePrice = $item->variant->compare_at_price ?? $product->compare_at_price;
                $weightGrams = $item->variant->weight_grams;
                $maxQty = $item->variant->stock_qty;
                $variantLabel = $item->variant->name;
                $available = $item->variant->is_active && $item->variant->stock_qty >= $item->quantity;
            } else {
                continue;
            }

            $lineSubtotal = $unitPrice * $item->quantity;
            $subtotal += $lineSubtotal;
            $totalWeight += $weightGrams * $item->quantity;
            if ($comparePrice && $comparePrice > $unitPrice) {
                $compareSavings += ($comparePrice - $unitPrice) * $item->quantity;
            }
            if ($product->is_laptop) {
                $laptopSubtotal += $lineSubtotal;
            }

            $items[] = [
                'id' => $item->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_slug' => $product->slug,
                'brand_name' => $product->brand?->name,
                'variant_id' => $item->product_variant_id,
                'unit_id' => $item->product_unit_id,
                'variant_label' => $variantLabel,
                'unit_price' => $unitPrice,
                'compare_at_price' => $comparePrice,
                'quantity' => $item->quantity,
                'max_qty' => $maxQty,
                'subtotal' => $lineSubtotal,
                'weight_grams' => $weightGrams,
                'warranty_label' => $product->warranty_type->getLabel().' · '.$product->warranty_duration_months.' Bln',
                'is_laptop' => $product->is_laptop,
                'available' => $available,
                'image' => $product->getFirstMediaUrl('images') ?: null,
            ];
        }

        $discountAmount = 0;
        $voucherData = null;
        if ($cart->voucher && $cart->voucher->isValidForAmount($subtotal)) {
            $discountAmount = $cart->voucher->calculateDiscount($subtotal);
            $voucherData = [
                'code' => $cart->voucher->code,
                'name' => $cart->voucher->name,
                'discount_amount' => $discountAmount,
            ];
        }

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'compare_savings' => $compareSavings,
            'discount_amount' => $discountAmount,
            'voucher' => $voucherData,
            'total_weight_grams' => $totalWeight,
            'laptop_subtotal' => $laptopSubtotal,
            'total_after_discount' => max(0, $subtotal - $discountAmount),
        ];
    }
}
