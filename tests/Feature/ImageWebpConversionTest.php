<?php

use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\WarrantyStatus;
use App\Enums\WarrantyType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use App\Services\Media\ImageWebpConverter;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Component as LivewireComponent;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

it('converts uploaded JPEG and PNG images to WebP and downscales oversized widths', function (): void {
    Storage::fake('public');

    $converter = app(ImageWebpConverter::class);
    $disk = Storage::disk('public');

    $jpeg = UploadedFile::fake()->image('laptop-hero.jpg', 2400, 1200);
    $png = UploadedFile::fake()->image('laptop-badge.png', 800, 600);

    $jpegPath = $converter->storeUploadedFile($jpeg, $disk, 'banners', 'hero-banner.jpg', 'public');
    $pngPath = $converter->storeUploadedFile($png, $disk, 'cms', 'badge.png', 'public');

    expect($jpegPath)->toBe('banners/hero-banner.webp')
        ->and($pngPath)->toBe('cms/badge.webp')
        ->and($disk->exists($jpegPath))->toBeTrue()
        ->and($disk->exists($pngPath))->toBeTrue()
        ->and($disk->mimeType($jpegPath))->toBe('image/webp')
        ->and($disk->mimeType($pngPath))->toBe('image/webp');

    [$width, $height] = getimagesize($disk->path($jpegPath));
    expect($width)->toBe(1920)
        ->and($height)->toBe(960);
});

it('keeps non-image and SVG files unchanged when storing uploads', function (): void {
    Storage::fake('public');

    $converter = app(ImageWebpConverter::class);
    $disk = Storage::disk('public');

    $svg = UploadedFile::fake()->createWithContent(
        'logo.svg',
        '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>',
    );
    $pdf = UploadedFile::fake()->create('manual.pdf', 50, 'application/pdf');

    $svgPath = $converter->storeUploadedFile($svg, $disk, 'brands', 'logo.svg', 'public');
    $pdfPath = $converter->storeUploadedFile($pdf, $disk, 'docs', 'manual.pdf', 'public');

    expect($svgPath)->toBe('brands/logo.svg')
        ->and($pdfPath)->toBe('docs/manual.pdf')
        ->and($disk->exists($svgPath))->toBeTrue()
        ->and($disk->exists($pdfPath))->toBeTrue();
});

it('configures Filament FileUpload and RichEditor globally to save images as WebP', function (): void {
    Storage::fake('public');
    Storage::fake('tmp-for-tests');
    config()->set('livewire.temporary_file_upload.disk', 'tmp-for-tests');

    $fakeImage = UploadedFile::fake()->image('product-photo.png', 1000, 750);
    $tempPath = Storage::disk('tmp-for-tests')->putFile('livewire-tmp', $fakeImage);
    $tempFile = TemporaryUploadedFile::createFromLivewire(basename($tempPath));

    $fileUpload = FileUpload::make('main_image_upload')
        ->disk('public')
        ->directory('products')
        ->image();

    $saveCallback = (new ReflectionProperty($fileUpload, 'saveUploadedFileUsing'))->getValue($fileUpload);
    $storedUploadPath = $fileUpload->evaluate($saveCallback, ['file' => $tempFile]);

    expect($storedUploadPath)->not->toBeNull()
        ->and(str_ends_with((string) $storedUploadPath, '.webp'))->toBeTrue()
        ->and(Storage::disk('public')->exists((string) $storedUploadPath))->toBeTrue()
        ->and(Storage::disk('public')->mimeType((string) $storedUploadPath))->toBe('image/webp');

    $livewireMock = Mockery::mock(LivewireComponent::class, HasSchemas::class);

    $richEditor = RichEditor::make('content')
        ->container(Schema::make($livewireMock))
        ->fileAttachmentsDisk('public')
        ->fileAttachmentsDirectory('editor-images');

    $attachmentCallback = (new ReflectionProperty($richEditor, 'saveUploadedFileAttachmentUsing'))->getValue($richEditor);
    $storedAttachmentPath = $richEditor->evaluate($attachmentCallback, ['file' => $tempFile]);

    expect($storedAttachmentPath)->not->toBeNull()
        ->and(str_ends_with((string) $storedAttachmentPath, '.webp'))->toBeTrue()
        ->and(Storage::disk('public')->exists((string) $storedAttachmentPath))->toBeTrue()
        ->and(Storage::disk('public')->mimeType((string) $storedAttachmentPath))->toBe('image/webp');
});

it('converts warranty claim image attachments to WebP while preserving video attachments', function (): void {
    Storage::fake('public');
    config()->set('media-library.disk_name', 'public');

    $user = User::factory()->create(['phone' => '081234567890']);
    $brand = Brand::query()->create(['name' => 'Lenovo', 'slug' => 'lenovo']);
    $category = Category::query()->create(['name' => 'Laptop', 'slug' => 'laptop']);
    $product = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'ThinkPad X1 Carbon',
        'slug' => 'thinkpad-x1-carbon',
        'sku' => 'LEN-X1C',
        'stock_mode' => StockMode::Quantity,
        'condition' => ProductCondition::New,
        'status' => ProductStatus::Published,
        'base_price' => 15000000,
    ]);

    $order = Order::query()->create([
        'order_number' => 'ANDX-WEBP-001',
        'user_id' => $user->id,
        'guest_name' => $user->name,
        'guest_email' => $user->email,
        'guest_phone' => '081234567890',
        'status' => OrderStatus::Completed,
        'fulfillment_type' => 'delivery',
        'subtotal_amount' => 15000000,
        'grand_total' => 15000000,
        'paid_at' => now(),
    ]);

    $orderItem = $order->items()->create([
        'product_id' => $product->id,
        'product_name_snapshot' => $product->name,
        'sku_snapshot' => $product->sku,
        'unit_price' => 15000000,
        'quantity' => 1,
        'subtotal' => 15000000,
        'weight_grams' => 2000,
        'warranty_type' => WarrantyType::Store,
        'warranty_duration_months' => 12,
    ]);

    $warranty = Warranty::query()->create([
        'serial_number' => 'SN-WEBP-TEST-001',
        'order_id' => $order->id,
        'order_item_id' => $orderItem->id,
        'product_id' => $product->id,
        'user_id' => $user->id,
        'warranty_type' => WarrantyType::Store,
        'duration_months' => 12,
        'starts_at' => now()->subDays(10),
        'ends_at' => now()->addMonths(11),
        'status' => WarrantyStatus::Active,
    ]);

    $photo = UploadedFile::fake()->image('broken-hinge.jpg', 1200, 900);
    $video = UploadedFile::fake()->create('screen-flicker.mp4', 200, 'video/mp4');

    $response = $this->actingAs($user)
        ->post(route('account.warranties.claim', $warranty), [
            'issue_description' => 'Engsel laptop retak dan layar berkedip saat dibuka.',
            'attachments' => [$photo, $video],
        ]);

    $response->assertRedirect();

    $claim = WarrantyClaim::query()->latest('id')->firstOrFail();
    $media = $claim->getMedia('attachments');

    expect($media)->toHaveCount(2);

    $imageMedia = $media->firstWhere('mime_type', 'image/webp');
    $videoMedia = $media->firstWhere('file_name', 'screen-flicker.mp4');

    expect($imageMedia)->not->toBeNull()
        ->and(str_ends_with($imageMedia->file_name, '.webp'))->toBeTrue()
        ->and($videoMedia)->not->toBeNull()
        ->and(str_ends_with($videoMedia->file_name, '.mp4'))->toBeTrue();
});
