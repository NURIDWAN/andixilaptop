<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Contracts\ShippingService;
use App\Contracts\TrackingService;
use App\Services\Media\ImageWebpConverter;
use App\Services\Payment\MidtransPaymentGateway;
use App\Services\Payment\QrislyPaymentGateway;
use App\Services\Shipping\KomerceRajaOngkirService;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use League\Flysystem\UnableToCheckFileExistence;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, function ($app): PaymentGateway {
            return match (config('services.payment_driver', 'midtrans')) {
                'qrisly' => $app->make(QrislyPaymentGateway::class),
                default => $app->make(MidtransPaymentGateway::class),
            };
        });
        $this->app->bind(ShippingService::class, KomerceRajaOngkirService::class);
        $this->app->bind(TrackingService::class, KomerceRajaOngkirService::class);
    }

    public function boot(): void
    {
        Passport::authorizationView(fn ($request, $authRequest) => view('mcp.authorize', [
            'client' => $authRequest->getClient(),
            'user' => $request->user(),
            'scopes' => $authRequest->getScopes(),
            'authToken' => $authRequest->getAuthToken(),
        ]));
        Passport::tokensCan([
            'mcp:use' => 'Read Andixi Laptop article data through MCP.',
        ]);

        RateLimiter::for('warranty-check', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('contact', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('search', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip().'|'.mb_strtolower((string) $request->input('email')));
        });

        RateLimiter::for('reviews', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('mcp', function (Request $request) {
            return Limit::perMinute(60)->by($request->user('api')?->getAuthIdentifier() ?? $request->ip());
        });

        FileUpload::configureUsing(function (FileUpload $component): void {
            $component->saveUploadedFileUsing(static function (BaseFileUpload $component, TemporaryUploadedFile $file): ?string {
                try {
                    if (! $file->exists()) {
                        return null;
                    }
                } catch (UnableToCheckFileExistence) {
                    return null;
                }

                return app(ImageWebpConverter::class)->storeUploadedFile(
                    file: $file,
                    disk: $component->getDisk(),
                    directory: $component->getDirectory() ?? '',
                    targetFilename: $component->getUploadedFileNameForStorage($file),
                    visibility: $component->getVisibility(),
                );
            });
        });

        RichEditor::configureUsing(function (RichEditor $component): void {
            $component->saveUploadedFileAttachmentUsing(static function (RichEditor $component, TemporaryUploadedFile $file): mixed {
                return app(ImageWebpConverter::class)->storeUploadedFile(
                    file: $file,
                    disk: $component->getFileAttachmentsDisk(),
                    directory: $component->getFileAttachmentsDirectory() ?? '',
                    targetFilename: $file->hashName(),
                    visibility: $component->getFileAttachmentsVisibility(),
                );
            });
        });
    }
}
