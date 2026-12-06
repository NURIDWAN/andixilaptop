<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\WarrantyClaimStatus;
use App\Enums\WarrantyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreAddressRequest;
use App\Http\Requests\Storefront\StoreWarrantyClaimRequest;
use App\Http\Resources\Storefront\StorefrontProductResource;
use App\Models\Address;
use App\Models\Service;
use App\Models\ServiceBooking;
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
        $hasRoles = $user->roles()->exists();
        $canCheckOrders = ! $hasRoles || $user->hasAnyPermission(['check_orders', 'manage_orders']);
        $canClaimWarranties = ! $hasRoles || $user->hasAnyPermission(['claim_warranties', 'manage_warranties']);
        $canBookService = ! $hasRoles || $user->hasAnyPermission(['create_service_bookings', 'manage_orders']);
        $isStaff = $user->isStaff();

        $orders = $canCheckOrders
            ? $user->orders()
                ->with(['items:id,order_id,product_name_snapshot,quantity', 'shipment:id,order_id,courier,service,tracking_number'])
                ->withSum('items', 'quantity')
                ->latest()
                ->limit(10)
                ->get()
                ->map(static fn ($o): array => [
                    'order_number' => $o->order_number,
                    'status' => $o->status->value,
                    'status_label' => $o->status->getLabel(),
                    'grand_total' => $o->grand_total,
                    'items_count' => (int) $o->items_sum_quantity,
                    'first_item_name' => $o->items->first()?->product_name_snapshot,
                    'courier_label' => $o->shipment
                        ? trim(($o->shipment->courier ?? '').' '.($o->shipment->service ?? ''))
                        : null,
                    'tracking_number' => $o->shipment?->tracking_number,
                    'created_at' => $o->created_at?->translatedFormat('d M Y H:i'),
                ])
            : [];

        $warranties = $canClaimWarranties
            ? Warranty::query()
                ->where(function ($query) use ($user): void {
                    $query->where('user_id', $user->id)
                        ->orWhereHas('order', static fn ($q) => $q->where('user_id', $user->id))
                        ->orWhereHas('serviceBooking', static fn ($q) => $q->where('user_id', $user->id));
                })
                ->with([
                    'product:id,name,slug',
                    'service:id,title',
                    'serviceBooking:id,booking_code,device_brand_model',
                    'claims' => static fn ($query) => $query->latest('id'),
                ])
                ->latest()
                ->get()
                ->map(static function (Warranty $w): array {
                    $effectiveStatus = $w->status;
                    if ($effectiveStatus === WarrantyStatus::Active && ! $w->isCurrentlyActive()) {
                        $effectiveStatus = WarrantyStatus::Expired;
                    }

                    $claims = $w->claims->map(static fn (WarrantyClaim $c): array => [
                        'claim_number' => $c->claim_number,
                        'status' => $c->status->value,
                        'status_label' => $c->status->getLabel(),
                        'created_at' => $c->created_at?->translatedFormat('d M Y H:i'),
                        'resolved_at' => $c->resolved_at?->translatedFormat('d M Y H:i'),
                        'resolution_notes' => $c->resolution_notes,
                        'rejection_reason' => $c->rejection_reason,
                    ])->values()->all();

                    return [
                        'id' => $w->id,
                        'warranty_code' => $w->warranty_code,
                        'serial_number' => $w->serial_number,
                        'source_label' => $w->source_type?->getLabel() ?? 'Produk',
                        'product_name' => $w->itemLabel(),
                        'warranty_type_label' => $w->warranty_type->getLabel(),
                        'status' => $effectiveStatus->value,
                        'status_label' => $effectiveStatus->getLabel(),
                        'generated_at' => ($w->generated_at ?? $w->created_at)?->translatedFormat('d M Y H:i'),
                        'starts_at' => $w->starts_at?->translatedFormat('d M Y'),
                        'ends_at' => $w->ends_at?->translatedFormat('d M Y'),
                        'coverage_summary' => $w->coverage_summary,
                        'is_active' => $w->isCurrentlyActive(),
                        'claims_count' => count($claims),
                        'last_used_at' => $claims[0]['created_at'] ?? null,
                        'claims' => $claims,
                    ];
                })
            : [];

        $bookings = $canBookService
            ? $user->serviceBookings()
                ->with('service:id,title')
                ->latest()
                ->limit(15)
                ->get()
                ->map(static fn (ServiceBooking $b): array => [
                    'booking_code' => $b->booking_code,
                    'service_title' => $b->service?->title,
                    'device_brand_model' => $b->device_brand_model,
                    'service_method' => $b->service_method,
                    'status' => $b->status,
                    'estimated_cost' => $b->estimated_cost,
                    'final_cost' => $b->final_cost,
                    'scheduled_at' => $b->scheduled_at?->translatedFormat('d M Y H:i'),
                    'created_at' => $b->created_at?->translatedFormat('d M Y H:i'),
                ])
            : [];

        $services = $canBookService
            ? Service::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'title'])
                ->map(static fn (Service $s): array => [
                    'id' => $s->id,
                    'title' => $s->title,
                ])
                ->all()
            : [];

        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->latest('id')
            ->get();

        $wishlistProducts = $isStaff
            ? $user->wishlists()
                ->with('product.brand', 'product.category', 'product.variants', 'product.units', 'product.media')
                ->get()
                ->pluck('product')
                ->filter()
                ->values()
            : collect();

        return Inertia::render('Account/Dashboard', [
            'orders' => $orders,
            'warranties' => $warranties,
            'bookings' => $bookings,
            'services' => $services,
            'addresses' => $addresses,
            'wishlistProducts' => StorefrontProductResource::collection($wishlistProducts)->resolve($request),
            'memberSince' => $user->created_at?->translatedFormat('M Y'),
            'capabilities' => [
                'can_check_orders' => $canCheckOrders,
                'can_claim_warranties' => $canClaimWarranties,
                'can_book_service' => $canBookService,
                'is_staff' => $isStaff,
            ],
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $request->user()->update($validated);

        return back()->with('success', 'Data diri berhasil diperbarui.');
    }

    public function storeAddress(StoreAddressRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $shouldBeDefault = ! empty($validated['is_default']) || $user->addresses()->doesntExist();
        if ($shouldBeDefault) {
            $user->addresses()->update(['is_default' => false]);
        }

        $validated['is_default'] = $shouldBeDefault;
        $user->addresses()->create($validated);

        return back()->with('success', 'Alamat berhasil ditambahkan.');
    }

    public function setDefaultAddress(Request $request, Address $address): RedirectResponse
    {
        if (! $request->user()->can('update', $address)) {
            abort(403);
        }

        $request->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return back()->with('success', 'Alamat utama berhasil diperbarui.');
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
        $user = $request->user();
        if ($user->roles()->exists() && ! $user->hasAnyPermission(['claim_warranties', 'manage_warranties'])) {
            abort(403, 'Anda tidak memiliki izin untuk mengajukan klaim garansi.');
        }

        if (! $user->can('view', $warranty)) {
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
            'serial_number' => $warranty->serial_number ?? $warranty->warranty_code,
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
