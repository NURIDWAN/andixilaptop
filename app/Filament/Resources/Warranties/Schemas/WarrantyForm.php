<?php

namespace App\Filament\Resources\Warranties\Schemas;

use App\Enums\WarrantySource;
use App\Enums\WarrantyStatus;
use App\Enums\WarrantyType;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\Setting;
use App\Models\Warranty;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class WarrantyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Data Garansi')
                    ->columns(2)
                    ->schema([
                        TextInput::make('warranty_code')
                            ->label('ID Garansi')
                            ->default(fn (): string => Warranty::generateWarrantyCode())
                            ->disabled()
                            ->dehydrated()
                            ->required()
                            ->unique(ignoreRecord: true),
                        DateTimePicker::make('generated_at')
                            ->label('Tanggal Generate')
                            ->default(fn () => now())
                            ->disabled()
                            ->dehydrated()
                            ->required(),
                        Select::make('source_type')
                            ->label('Sumber Garansi')
                            ->options(WarrantySource::class)
                            ->default(WarrantySource::Product->value)
                            ->live()
                            ->required()
                            ->afterStateUpdated(function (WarrantySource|string|null $state, Set $set): void {
                                if (self::isSource($state, WarrantySource::Service)) {
                                    $set('product_id', null);
                                    $set('order_id', null);
                                    $set('order_item_id', null);
                                    $set('warranty_type', WarrantyType::Store->value);
                                } else {
                                    $set('service_id', null);
                                    $set('service_booking_id', null);
                                }
                            }),
                        Select::make('product_id')
                            ->label('Produk')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->visible(fn (Get $get): bool => self::isSource($get('source_type'), WarrantySource::Product))
                            ->required(fn (Get $get): bool => self::isSource($get('source_type'), WarrantySource::Product))
                            ->afterStateUpdated(fn ($state, Get $get, Set $set) => self::applyProductDefaults($state ? (int) $state : null, $get, $set)),
                        Select::make('order_id')
                            ->label('Pesanan')
                            ->relationship('order', 'order_number')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->visible(fn (Get $get): bool => self::isSource($get('source_type'), WarrantySource::Product)),
                        Select::make('order_item_id')
                            ->label('Item Pesanan')
                            ->relationship('orderItem', 'id')
                            ->searchable()
                            ->nullable()
                            ->visible(fn (Get $get): bool => self::isSource($get('source_type'), WarrantySource::Product)),
                        Select::make('service_id')
                            ->label('Layanan')
                            ->relationship('service', 'title')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->visible(fn (Get $get): bool => self::isSource($get('source_type'), WarrantySource::Service))
                            ->required(fn (Get $get): bool => self::isSource($get('source_type'), WarrantySource::Service))
                            ->afterStateUpdated(fn ($state, Get $get, Set $set) => self::applyServiceDefaults($state ? (int) $state : null, $get, $set)),
                        Select::make('service_booking_id')
                            ->label('Booking Servis')
                            ->relationship('serviceBooking', 'booking_code')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->live()
                            ->visible(fn (Get $get): bool => self::isSource($get('source_type'), WarrantySource::Service))
                            ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                if (blank($state)) {
                                    return;
                                }

                                $booking = ServiceBooking::query()->find($state);
                                if (! $booking) {
                                    return;
                                }

                                if ($booking->service_id) {
                                    $set('service_id', $booking->service_id);
                                    self::applyServiceDefaults((int) $booking->service_id, $get, $set);
                                }
                                if ($booking->user_id) {
                                    $set('user_id', $booking->user_id);
                                }
                            }),
                        Select::make('user_id')
                            ->label('Pemilik')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->default(null),
                        Select::make('warranty_type')
                            ->label('Jenis Garansi')
                            ->options(WarrantyType::class)
                            ->default(WarrantyType::Official->value)
                            ->required(),
                        TextInput::make('duration_months')
                            ->label('Durasi (Bulan)')
                            ->required()
                            ->numeric()
                            ->minValue(1),
                        TextInput::make('replaced_from_warranty_id')
                            ->label('Pengganti dari Garansi ID')
                            ->numeric()
                            ->default(null),
                        DatePicker::make('starts_at')
                            ->label('Mulai Berlaku')
                            ->default(fn () => now()->toDateString())
                            ->required(),
                        DatePicker::make('ends_at')
                            ->label('Berakhir')
                            ->required(),
                    ]),

                Section::make('Cakupan & Status')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label('Status Garansi')
                            ->options(WarrantyStatus::class)
                            ->default(WarrantyStatus::Active->value)
                            ->required(),
                        Textarea::make('coverage_summary')
                            ->label('Ringkasan Cakupan')
                            ->default(null)
                            ->columnSpanFull(),
                        Textarea::make('exclusions')
                            ->label('Pengecualian')
                            ->default(null)
                            ->columnSpanFull(),
                        Textarea::make('void_reason')
                            ->label('Alasan Pembatalan')
                            ->default(null)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeSourceData(array $data): array
    {
        $source = $data['source_type'] ?? WarrantySource::Product->value;
        $sourceValue = $source instanceof WarrantySource ? $source->value : (string) $source;

        if ($sourceValue === WarrantySource::Service->value) {
            $data['product_id'] = null;
            $data['order_id'] = null;
            $data['order_item_id'] = null;
        } else {
            $data['source_type'] = WarrantySource::Product->value;
            $data['service_id'] = null;
            $data['service_booking_id'] = null;
        }

        if (blank($data['warranty_code'] ?? null)) {
            $data['warranty_code'] = Warranty::generateWarrantyCode();
        }

        if (blank($data['generated_at'] ?? null)) {
            $data['generated_at'] = now();
        }

        return $data;
    }

    public static function applyServiceDefaults(?int $serviceId, Get $get, Set $set): void
    {
        if (! $serviceId) {
            return;
        }

        $service = Service::query()->find($serviceId);
        if (! $service) {
            return;
        }

        $months = self::parseWarrantyDurationMonths($service->warranty_label ?: $service->badge);
        $startsAt = self::resolveStartsAt($get('starts_at'));

        $set('warranty_type', WarrantyType::Store->value);
        $set('duration_months', $months);
        $set('starts_at', $startsAt->toDateString());
        $set('ends_at', $startsAt->copy()->addMonths($months)->toDateString());

        $summary = "Garansi layanan {$service->title}";
        if (filled($service->warranty_label)) {
            $summary .= " ({$service->warranty_label})";
        }
        if (filled($service->description)) {
            $summary .= " — {$service->description}";
        }
        $set('coverage_summary', $summary);
    }

    public static function applyProductDefaults(?int $productId, Get $get, Set $set): void
    {
        if (! $productId) {
            return;
        }

        $product = Product::query()->find($productId);
        if (! $product) {
            return;
        }

        $months = max(1, (int) ($product->warranty_duration_months ?: Setting::getValue('default_store_warranty_months', 3)));
        $startsAt = self::resolveStartsAt($get('starts_at'));
        $warrantyType = $product->warranty_type instanceof WarrantyType
            ? $product->warranty_type->value
            : (string) ($product->warranty_type ?: WarrantyType::Official->value);

        $set('warranty_type', $warrantyType);
        $set('duration_months', $months);
        $set('starts_at', $startsAt->toDateString());
        $set('ends_at', $startsAt->copy()->addMonths($months)->toDateString());
    }

    public static function parseWarrantyDurationMonths(?string $label): int
    {
        $defaultMonths = max(1, (int) Setting::getValue('default_store_warranty_months', 3));

        if (blank($label)) {
            return $defaultMonths;
        }

        $normalized = strtolower(trim($label));

        if (preg_match('/(\d+)\s*(tahun|thn|year|yr)/i', $normalized, $matches) === 1) {
            return max(1, (int) $matches[1] * 12);
        }

        if (preg_match('/(\d+)\s*(bulan|bln|month|mo)/i', $normalized, $matches) === 1) {
            return max(1, (int) $matches[1]);
        }

        if (preg_match('/(\d+)\s*(hari|day)/i', $normalized, $matches) === 1) {
            return max(1, (int) ceil((int) $matches[1] / 30));
        }

        return $defaultMonths;
    }

    private static function resolveStartsAt(mixed $startsAt): Carbon
    {
        if (filled($startsAt)) {
            return Carbon::parse($startsAt);
        }

        return now();
    }

    private static function isSource(mixed $state, WarrantySource $target): bool
    {
        $value = $state instanceof WarrantySource ? $state->value : (string) ($state ?? WarrantySource::Product->value);

        return $value === $target->value;
    }
}
