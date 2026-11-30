<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\WarrantyClaimStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreAddressRequest;
use App\Http\Requests\Storefront\StoreWarrantyClaimRequest;
use App\Http\Resources\Storefront\StorefrontProductResource;
use App\Models\Address;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use App\Services\Media\ImageWebpConverter;
use App\Services\Notification\TransactionalMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $user = $request->user();

        $orders = $user->orders()
            ->with(['items', 'latestPayment'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(static fn ($o): array => [
                'order_number' => $o->order_number,
                'status' => $o->status->value,
                'status_label' => $o->status->getLabel(),
                'grand_total' => $o->grand_total,
                'items_count' => $o->items->sum('quantity'),
                'created_at' => $o->created_at?->translatedFormat('d M Y H:i'),
            ]);

        $warranties = $user->warranties()
            ->with(['product:id,name,slug', 'claims'])
            ->latest()
            ->get()
            ->map(static fn (Warranty $w): array => [
                'id' => $w->id,
                'serial_number' => $w->serial_number,
                'product_name' => $w->product?->name ?? '-',
                'warranty_type_label' => $w->warranty_type->getLabel(),
                'status' => $w->status->value,
                'status_label' => $w->status->getLabel(),
                'starts_at' => $w->starts_at?->translatedFormat('d M Y'),
                'ends_at' => $w->ends_at?->translatedFormat('d M Y'),
                'is_active' => $w->isCurrentlyActive(),
                'claims' => $w->claims->map(static fn (WarrantyClaim $c): array => [
                    'claim_number' => $c->claim_number,
                    'status_label' => $c->status->getLabel(),
                    'created_at' => $c->created_at?->translatedFormat('d M Y'),
                ])->all(),
            ]);

        $addresses = $user->addresses()->orderByDesc('is_default')->get();

        $wishlistProducts = $user->wishlists()
            ->with('product.brand', 'product.category', 'product.variants', 'product.units', 'product.media')
            ->get()
            ->pluck('product')
            ->filter()
            ->values();

        return Inertia::render('Account/Dashboard', [
            'orders' => $orders,
            'warranties' => $warranties,
            'addresses' => $addresses,
            'wishlistProducts' => StorefrontProductResource::collection($wishlistProducts)->resolve($request),
        ]);
    }

    public function storeAddress(StoreAddressRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if (! empty($validated['is_default'])) {
            $user->addresses()->update(['is_default' => false]);
        }

        $user->addresses()->create($validated);

        return back()->with('success', 'Alamat berhasil ditambahkan.');
    }

    public function deleteAddress(Request $request, Address $address): RedirectResponse
    {
        if (! $request->user()->can('delete', $address)) {
            abort(403);
        }

        $address->delete();

        return back()->with('success', 'Alamat dihapus.');
    }

    public function submitClaim(StoreWarrantyClaimRequest $request, Warranty $warranty): RedirectResponse
    {
        if (! $request->user()->can('view', $warranty)) {
            abort(403);
        }

        if (! $warranty->isCurrentlyActive()) {
            return back()->with('error', 'Masa berlaku garansi sudah berakhir atau gugur.');
        }

        $validated = $request->validated();

        $claim = WarrantyClaim::query()->create([
            'claim_number' => 'CLM-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
            'warranty_id' => $warranty->id,
            'user_id' => $request->user()->id,
            'serial_number' => $warranty->serial_number,
            'issue_description' => $validated['issue_description'],
            'status' => WarrantyClaimStatus::Submitted,
        ]);

        $imageConverter = app(ImageWebpConverter::class);

        foreach ($request->file('attachments', []) as $file) {
            $imageConverter->addMedia($claim, $file, 'attachments');
        }

        app(TransactionalMailService::class)->sendWarrantyClaimSubmitted($claim);

        return back()->with('success', "Klaim garansi {$claim->claim_number} berhasil diajukan.");
    }

    public function toggleWishlist(Request $request): RedirectResponse
    {
        $productId = (int) $request->input('product_id');
        $user = $request->user();

        $existing = $user->wishlists()->where('product_id', $productId)->first();
        if ($existing) {
            $existing->delete();

            return back()->with('success', 'Produk dihapus dari wishlist.');
        }

        $user->wishlists()->create(['product_id' => $productId]);

        return back()->with('success', 'Produk disimpan ke wishlist.');
    }
}
