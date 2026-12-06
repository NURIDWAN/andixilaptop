<?php

use App\Http\Controllers\Mcp\ArticlePreviewController;
use App\Http\Controllers\Mcp\ArticlesMcpController;
use App\Http\Controllers\Storefront\AccountController;
use App\Http\Controllers\Storefront\AuthController;
use App\Http\Controllers\Storefront\BlogController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\OrderController;
use App\Http\Controllers\Storefront\PageController;
use App\Http\Controllers\Storefront\SitemapController;
use App\Http\Controllers\Storefront\WarrantyController;
use App\Http\Controllers\Webhooks\MidtransWebhookController;
use App\Http\Controllers\Webhooks\QrislyWebhookController;
use App\Http\Controllers\Webhooks\TebarWebhookController;
use Illuminate\Support\Facades\Route;

// Company Profile & Static Pages
Route::get('/', HomeController::class)->name('home');
Route::get('/tentang-kami', [PageController::class, 'about'])->name('about');
Route::get('/layanan', [PageController::class, 'services'])->name('services');
Route::post('/layanan/booking', [PageController::class, 'bookService'])
    ->middleware('throttle:contact')
    ->name('services.booking');
Route::get('/kontak', [PageController::class, 'contact'])->name('contact');
Route::post('/kontak', [PageController::class, 'submitContact'])
    ->middleware('throttle:contact')
    ->name('contact.submit');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/halaman/{slug}', [PageController::class, 'legal'])->name('legal');

// Catalog, Product Detail, Unit Detail & Compare
Route::get('/toko', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/produk/{slug}', [CatalogController::class, 'show'])->name('products.show');
Route::get('/unit/{slug}', [CatalogController::class, 'showUnit'])->name('units.show');
Route::get('/bandingkan', [CatalogController::class, 'compare'])->name('compare.index');
Route::post('/bandingkan/toggle', [CatalogController::class, 'toggleCompare'])->name('compare.toggle');
Route::get('/api/search-suggestions', [CatalogController::class, 'suggestions'])
    ->middleware('throttle:search')
    ->name('api.search-suggestions');

// MCP article management (Bearer token required by the controller)
Route::match(['GET', 'POST'], '/mcp', ArticlesMcpController::class)
    ->middleware('throttle:mcp')
    ->name('mcp.articles');

Route::get('/artikel/pratinjau/{post}', ArticlePreviewController::class)
    ->middleware(['auth', 'throttle:mcp'])
    ->name('articles.preview');

// Blog / Articles
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

// Cart & Checkout
Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::post('/keranjang/items', [CartController::class, 'store'])->name('cart.items.store');
Route::patch('/keranjang/items/{item}', [CartController::class, 'update'])->name('cart.items.update');
Route::delete('/keranjang/items/{item}', [CartController::class, 'destroy'])->name('cart.items.destroy');
Route::post('/keranjang/voucher', [CartController::class, 'applyVoucher'])->name('cart.voucher.apply');
Route::delete('/keranjang/voucher', [CartController::class, 'removeVoucher'])->name('cart.voucher.remove');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/api/shipping/destinations', [CheckoutController::class, 'searchDestinations'])
    ->middleware('throttle:search')
    ->name('api.shipping.destinations');
Route::post('/api/shipping/rates', [CheckoutController::class, 'calculateRates'])
    ->middleware('throttle:search')
    ->name('api.shipping.rates');

// Orders & Public Tracking
Route::get('/lacak-pesanan', [OrderController::class, 'trackForm'])->name('orders.track');
Route::post('/lacak-pesanan', [OrderController::class, 'track'])->name('orders.track.submit');
Route::get('/pesanan/{orderNumber}', [OrderController::class, 'show'])->name('orders.show');
Route::post('/pesanan/{orderNumber}/upload-bukti', [OrderController::class, 'uploadPaymentProof'])->name('orders.payment-proof.store');
Route::get('/pesanan/{orderNumber}/payment-status', [OrderController::class, 'paymentStatus'])->name('orders.payment-status');
Route::get('/pesanan/{orderNumber}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
Route::post('/pesanan/{orderNumber}/item/{orderItemId}/ulasan', [OrderController::class, 'storeReview'])
    ->middleware('throttle:reviews')
    ->name('orders.reviews.store');

// Public Warranty Check
Route::get('/cek-garansi', [WarrantyController::class, 'show'])->name('warranty.check');
Route::post('/cek-garansi', [WarrantyController::class, 'check'])
    ->middleware('throttle:warranty-check')
    ->name('warranty.check.submit');

// Customer Auth & Account
Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.submit');
    Route::get('/daftar', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.submit');
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

Route::post('/keluar', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->prefix('/akun')->name('account.')->group(function (): void {
    Route::get('/', [AccountController::class, 'dashboard'])->name('dashboard');
    Route::patch('/profil', [AccountController::class, 'updateProfile'])->name('profile.update');
    Route::post('/alamat', [AccountController::class, 'storeAddress'])->name('addresses.store');
    Route::patch('/alamat/{address}/default', [AccountController::class, 'setDefaultAddress'])->name('addresses.default');
    Route::delete('/alamat/{address}', [AccountController::class, 'deleteAddress'])->name('addresses.destroy');
    Route::post('/garansi/{warranty}/klaim', [AccountController::class, 'submitClaim'])->name('warranties.claim');
    Route::post('/wishlist/toggle', [AccountController::class, 'toggleWishlist'])->name('wishlist.toggle');
});

// SEO & Webhooks
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [SitemapController::class, 'llms'])->name('llms');
Route::post('/webhooks/midtrans', MidtransWebhookController::class)->name('webhooks.midtrans');
Route::post('/webhooks/qrisly', QrislyWebhookController::class)->name('webhooks.qrisly');
Route::post('/webhooks/tebar', TebarWebhookController::class)->name('webhooks.tebar');
