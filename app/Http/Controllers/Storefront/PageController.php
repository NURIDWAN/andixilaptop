<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ContactMessageRequest;
use App\Http\Requests\Storefront\ServiceBookingRequest;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\Testimonial;
use App\Services\Content\PublicContentService;
use App\Services\Notification\TransactionalMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function __construct(
        private readonly PublicContentService $contentService,
        private readonly TransactionalMailService $transactionalMailService,
    ) {}

    public function about(): Response
    {
        $testimonials = Testimonial::query()
            ->where('is_published', true)
            ->latest()
            ->limit(6)
            ->get(['id', 'customer_name', 'customer_role', 'product_bought', 'rating', 'content']);

        return Inertia::render('About', [
            'testimonials' => $testimonials,
            'cms' => $this->contentService->about(),
        ]);
    }

    public function services(): Response
    {
        $services = Service::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (Service $service): array => [
                'id' => $service->id,
                'title' => $service->title,
                'slug' => $service->slug,
                'category' => $service->category,
                'badge' => $service->badge,
                'description' => $service->description,
                'price_from' => $service->price_from,
                'price_label' => $service->displayPrice(),
                'estimated_duration' => $service->estimated_duration,
                'warranty_label' => $service->warranty_label,
                'show_in_pricing_table' => $service->show_in_pricing_table,
            ])
            ->values()
            ->all();

        $categories = array_values(array_unique(array_filter(array_column($services, 'category'))));

        return Inertia::render('Services', [
            'services' => $services,
            'categories' => $categories,
            'cms' => $this->contentService->services(),
        ]);
    }

    public function bookService(ServiceBookingRequest $request): RedirectResponse
    {
        $user = $request->user();
        if ($user && $user->roles()->exists() && ! $user->hasAnyPermission(['create_service_bookings', 'manage_orders'])) {
            abort(403, 'Anda tidak memiliki izin untuk mengisi form booking.');
        }

        $validated = $request->validated();

        $booking = ServiceBooking::query()->create([
            'booking_code' => 'SRV-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
            'user_id' => $request->user()?->id,
            'service_id' => $validated['service_id'] ?? null,
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'customer_email' => $validated['customer_email'] ?? null,
            'device_brand_model' => $validated['device_brand_model'],
            'service_method' => $validated['service_method'],
            'issue_description' => $validated['issue_description'],
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'status' => 'pending',
        ]);

        $this->transactionalMailService->sendServiceBookingCreated($booking);

        return back()->with('success', "Booking service {$booking->booking_code} berhasil dibuat! Tim teknisi kami akan segera menghubungi Anda.");
    }

    public function contact(Request $request): Response
    {
        $faqs = Faq::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->limit(3)
            ->get(['id', 'category', 'question', 'answer']);

        return Inertia::render('Contact', [
            'faqs' => $faqs,
            'cms' => $this->contentService->contact(),
            'prefillSubject' => (string) $request->query('layanan', ''),
        ]);
    }

    public function submitContact(ContactMessageRequest $request): RedirectResponse
    {
        $contactMessage = ContactMessage::query()->create([
            ...$request->validated(),
            'status' => 'new',
        ]);

        $this->transactionalMailService->sendContactMessageReceived($contactMessage);

        return back()->with('success', 'Pesan Anda telah kami terima. Tim teknisi kami akan segera menghubungi Anda.');
    }

    public function faq(): Response
    {
        $faqs = Faq::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get(['id', 'category', 'question', 'answer']);

        return Inertia::render('FaqWarranty', [
            'faqs' => $faqs,
            'cms' => $this->contentService->faq(),
        ]);
    }

    public function legal(string $slug): Response
    {
        $page = Page::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return Inertia::render('LegalPage', [
            'page' => [
                'title' => $page->title,
                'slug' => $page->slug,
                'content' => $page->content,
                'seo_title' => $page->seo_title,
                'seo_description' => $page->seo_description,
                'updated_at' => $page->updated_at?->translatedFormat('d M Y'),
            ],
        ]);
    }
}
