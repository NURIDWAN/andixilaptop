<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Services\Payment\QrislyPaymentGateway;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Throwable;
use UnitEnum;

class StoreSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan Toko';

    protected static ?string $title = 'Pengaturan Toko & Integrasi';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan & Akses';

    protected static ?int $navigationSort = 99;

    protected string $view = 'filament.pages.store-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]);
    }

    public function mount(): void
    {
        $this->form->fill([
            'store_name' => Setting::getValue('store_name', 'Andixi Laptop'),
            'brand_logo' => Setting::getValue('brand_logo', ''),
            'brand_favicon' => Setting::getValue('brand_favicon', ''),
            'store_tagline' => Setting::getValue('store_tagline', ''),
            'store_phone' => Setting::getValue('store_phone', ''),
            'store_whatsapp' => Setting::getValue('store_whatsapp', ''),
            'store_email' => Setting::getValue('store_email', ''),
            'store_address' => Setting::getValue('store_address', ''),
            'store_opening_hours' => Setting::getValue('store_opening_hours', ''),
            'store_maps_embed_url' => Setting::getValue('store_maps_embed_url', ''),
            'store_announcement' => Setting::getValue('store_announcement', 'Garansi Unit Grade A+ & Resmi · Bisa Ambil di Workshop atau Kirim Seluruh Indonesia'),
            'store_footer_description' => Setting::getValue('store_footer_description', ''),
            'social_instagram' => Setting::getValue('social_instagram', ''),
            'social_tiktok' => Setting::getValue('social_tiktok', ''),
            'social_youtube' => Setting::getValue('social_youtube', ''),
            'origin_destination_id' => Setting::getValue('origin_destination_id', ''),
            'active_couriers' => Setting::getValue('active_couriers', ['jne', 'jnt', 'pos']),
            'packaging_weight_grams' => Setting::getValue('packaging_weight_grams', 500),
            'extra_packing_fee' => Setting::getValue('extra_packing_fee', 25000),
            'insurance_rate_percent' => Setting::getValue('insurance_rate_percent', 0.5),
            'insurance_min_fee' => Setting::getValue('insurance_min_fee', 10000),
            'free_shipping_min_subtotal' => Setting::getValue('free_shipping_min_subtotal', 0),
            'free_shipping_max_subsidy' => Setting::getValue('free_shipping_max_subsidy', 0),
            'pickup_enabled' => Setting::getValue('pickup_enabled', true),
            'payment_gateway_enabled' => Setting::getValue('payment_gateway_enabled', true),
            'payment_manual_enabled' => Setting::getValue('payment_manual_enabled', true),
            'manual_bank_name' => Setting::getValue('manual_bank_name', ''),
            'manual_bank_account_number' => Setting::getValue('manual_bank_account_number', ''),
            'manual_bank_account_holder' => Setting::getValue('manual_bank_account_holder', ''),
            'manual_payment_instructions' => Setting::getValue('manual_payment_instructions', ''),
            'payment_expiry_hours_va' => Setting::getValue('payment_expiry_hours_va', 24),
            'payment_expiry_hours_qris' => Setting::getValue('payment_expiry_hours_qris', 2),
            'gateway_fee_bearer' => Setting::getValue('gateway_fee_bearer', 'store'),
            'gateway_fee_flat' => Setting::getValue('gateway_fee_flat', 0),
            'warranty_start_trigger' => Setting::getValue('warranty_start_trigger', 'shipped'),
            'default_store_warranty_months' => Setting::getValue('default_store_warranty_months', 3),
            'unit_min_photos' => Setting::getValue('unit_min_photos', 4),
            'require_serial_on_new_laptops' => Setting::getValue('require_serial_on_new_laptops', true),
            'notify_store_on_order_received' => Setting::getValue('notify_store_on_order_received', true),
            'notify_customer_on_order_received' => Setting::getValue('notify_customer_on_order_received', true),
            'order_notification_emails' => Setting::getValue('order_notification_emails', []),
            'qrisly_qris_id' => Setting::getValue('qrisly_qris_id', ''),
            'qrisly_merchant_name' => Setting::getValue('qrisly_merchant_name', ''),
            'qrisly_label' => Setting::getValue('qrisly_label', Setting::getValue('store_name', 'Andixi Laptop')),
            'qrisly_static_qris_image' => Setting::getValue('qrisly_static_qris_image', ''),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Logo & Favicon')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('brand_logo')
                            ->label('Logo Toko')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->maxFiles(1)
                            ->maxSize(2048),
                        FileUpload::make('brand_favicon')
                            ->label('Favicon / Ikon Browser')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->acceptedFileTypes(['image/x-icon', 'image/png', 'image/svg+xml'])
                            ->maxFiles(1)
                            ->maxSize(1024),
                    ]),

                Section::make('Identitas Toko & Local SEO (NAP)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('store_name')->label('Nama Toko')->required(),
                        TextInput::make('store_tagline')->label('Tagline'),
                        TextInput::make('store_phone')->label('Telepon')->required(),
                        TextInput::make('store_whatsapp')->label('Nomor WhatsApp (62...)')->required(),
                        TextInput::make('store_email')->label('Email Toko')->email()->required(),
                        TextInput::make('store_opening_hours')->label('Jam Operasional'),
                        TextInput::make('store_address')->label('Alamat Fisik')->columnSpanFull(),
                        TextInput::make('store_maps_embed_url')
                            ->label('Google Maps Embed URL')
                            ->placeholder('https://www.google.com/maps/embed?pb=...')
                            ->helperText('Tempel URL embed Google Maps atau kode <iframe> dari Google Maps. Sistem akan mengambil URL src secara otomatis.')
                            ->url()
                            ->columnSpanFull(),
                        TextInput::make('store_announcement')->label('Teks Pengumuman Utility Bar Toko')->columnSpanFull(),
                        Textarea::make('store_footer_description')->label('Deskripsi Singkat Footer')->rows(2)->columnSpanFull(),
                        TextInput::make('social_instagram')->label('URL Instagram')->url(),
                        TextInput::make('social_tiktok')->label('URL TikTok')->url(),
                        TextInput::make('social_youtube')->label('URL YouTube')->url(),
                    ]),

                Section::make('Ongkos Kirim & Pengemasan (RajaOngkir Komerce v1)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('origin_destination_id')->label('ID Lokasi Asal Toko')->required(),
                        TagsInput::make('active_couriers')->label('Kode Kurir Aktif (mis. jne, jnt, pos)'),
                        TextInput::make('packaging_weight_grams')->label('Berat Kemasan Tambahan (Gram)')->numeric()->required(),
                        TextInput::make('extra_packing_fee')->label('Biaya Packing Tambahan (Rp)')->numeric()->prefix('Rp')->required(),
                        TextInput::make('insurance_rate_percent')->label('Tarif Asuransi Wajib Laptop (%)')->numeric()->step(0.1)->required(),
                        TextInput::make('insurance_min_fee')->label('Biaya Minimum Asuransi (Rp)')->numeric()->prefix('Rp')->required(),
                        TextInput::make('free_shipping_min_subtotal')->label('Minimal Belanja Subsidi Ongkir (Rp)')->numeric()->prefix('Rp'),
                        TextInput::make('free_shipping_max_subsidy')->label('Maksimal Subsidi Ongkir (Rp)')->numeric()->prefix('Rp'),
                        Toggle::make('pickup_enabled')->label('Aktifkan Ambil di Toko (Pickup)'),
                    ]),

                Section::make('Pembayaran & Batas Waktu')
                    ->columns(2)
                    ->schema([
                        Toggle::make('payment_gateway_enabled')
                            ->label('Aktifkan Pembayaran Otomatis (Payment Gateway)')
                            ->helperText('Pembayaran otomatis via Midtrans / QRISLY sesuai driver gateway aktif.'),
                        Toggle::make('payment_manual_enabled')
                            ->label('Aktifkan Pembayaran Manual (Transfer Bank)')
                            ->helperText('Pelanggan transfer ke rekening toko, mengunggah bukti bayar, dan dikonfirmasi admin.'),
                        TextInput::make('payment_expiry_hours_va')->label('Batas Bayar VA / Transfer Manual (Jam)')->numeric()->minValue(1)->required(),
                        TextInput::make('payment_expiry_hours_qris')->label('Batas Bayar QRIS / E-Wallet (Jam)')->numeric()->minValue(1)->required(),
                        Select::make('gateway_fee_bearer')
                            ->label('Penanggung Biaya Payment Gateway')
                            ->options([
                                'store' => 'Ditanggung Toko',
                                'customer' => 'Dibebankan ke Pelanggan',
                            ])
                            ->required(),
                        TextInput::make('gateway_fee_flat')->label('Biaya Tetap Gateway (Rp)')->numeric()->prefix('Rp'),
                    ]),

                Section::make('Rekening Pembayaran Manual (Transfer Bank)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('manual_bank_name')
                            ->label('Nama Bank')
                            ->placeholder('mis. BCA / Mandiri / BRI'),
                        TextInput::make('manual_bank_account_number')
                            ->label('Nomor Rekening')
                            ->placeholder('mis. 1234567890'),
                        TextInput::make('manual_bank_account_holder')
                            ->label('Atas Nama Rekening')
                            ->placeholder('mis. PT Andixi Laptop Indonesia')
                            ->columnSpanFull(),
                        Textarea::make('manual_payment_instructions')
                            ->label('Instruksi Tambahan Transfer Manual')
                            ->rows(2)
                            ->placeholder('mis. Mohon cantumkan nomor pesanan pada berita transfer dan unggah bukti transfer.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Aturan Nomor Seri & Garansi')
                    ->columns(2)
                    ->schema([
                        Select::make('warranty_start_trigger')
                            ->label('Tanggal Mulai Garansi')
                            ->options([
                                'invoice' => 'Tanggal Faktur / Pembayaran',
                                'shipped' => 'Tanggal Kirim',
                                'delivered' => 'Tanggal Diterima / Selesai',
                            ])
                            ->required(),
                        TextInput::make('default_store_warranty_months')->label('Durasi Default Garansi Toko (Bulan)')->numeric()->minValue(1)->required(),
                        TextInput::make('unit_min_photos')->label('Minimal Foto per Unit Bekas')->numeric()->minValue(1)->required(),
                        Toggle::make('require_serial_on_new_laptops')->label('Wajib Input Nomor Seri untuk Laptop Baru Sebelum Kirim'),
                    ]),

                Section::make('Notifikasi Email Pesanan')
                    ->columns(2)
                    ->schema([
                        Toggle::make('notify_store_on_order_received')
                            ->label('Kirim Notifikasi Email ke Toko Saat Pesanan Diterima')
                            ->helperText('Meneruskan email notifikasi ke toko saat ada pesanan masuk atau pembayaran diterima.'),
                        Toggle::make('notify_customer_on_order_received')
                            ->label('Kirim Email Konfirmasi ke Pelanggan Saat Pesanan Diterima')
                            ->helperText('Mengirim email status pesanan dan konfirmasi pembayaran ke email pelanggan.'),
                        TagsInput::make('order_notification_emails')
                            ->label('Email Toko untuk Meneruskan Notifikasi')
                            ->placeholder('Tambah email lalu tekan Enter (mis. admin@andixilaptop.com)')
                            ->nestedRecursiveRules(['email'])
                            ->helperText('Jika dikosongkan, notifikasi diteruskan ke Email Toko utama di bagian Identitas Toko.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Pembayaran QRIS (QRISLY)')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('qrisly_static_qris_image')
                            ->label('Unggah Gambar QRIS Statis (PNG/JPG)')
                            ->image()
                            ->disk('public')
                            ->directory('qris')
                            ->maxFiles(1)
                            ->maxSize(2048)
                            ->helperText('Saat disimpan, gambar QRIS statis otomatis dikirim ke QRISLY untuk mendapatkan qris_id.'),
                        TextInput::make('qrisly_label')
                            ->label('Label / Nama QRIS')
                            ->placeholder('Andixi Laptop')
                            ->helperText('Nama identitas toko yang dikirim saat mendaftarkan QRIS ke QRISLY.'),
                        TextInput::make('qrisly_qris_id')
                            ->label('QRIS ID Aktif (qris_id)')
                            ->placeholder('Terisi otomatis setelah unggah QRIS statis')
                            ->helperText('Bisa juga diisi manual jika sudah punya qris_id dari dashboard QRISLY.'),
                        TextInput::make('qrisly_merchant_name')
                            ->label('Nama Merchant QRIS')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Terisi otomatis dari respons QRISLY'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $previousQrisImage = (string) Setting::getValue('qrisly_static_qris_image', '');

        if (! empty($state['store_maps_embed_url']) && is_string($state['store_maps_embed_url'])) {
            $rawEmbed = trim($state['store_maps_embed_url']);
            if (preg_match('/src=["\']([^"\']+)["\']/i', $rawEmbed, $matches) === 1) {
                $state['store_maps_embed_url'] = trim($matches[1]);
            } else {
                $state['store_maps_embed_url'] = $rawEmbed;
            }
        }

        $mapping = [
            'store_name' => ['store', 'string'],
            'brand_logo' => ['branding', 'string'],
            'brand_favicon' => ['branding', 'string'],
            'store_tagline' => ['store', 'string'],
            'store_phone' => ['store', 'string'],
            'store_whatsapp' => ['store', 'string'],
            'store_email' => ['store', 'string'],
            'store_opening_hours' => ['store', 'string'],
            'store_address' => ['store', 'string'],
            'store_maps_embed_url' => ['store', 'string'],
            'store_announcement' => ['store', 'string'],
            'store_footer_description' => ['store', 'string'],
            'social_instagram' => ['store', 'string'],
            'social_tiktok' => ['store', 'string'],
            'social_youtube' => ['store', 'string'],
            'origin_destination_id' => ['shipping', 'string'],
            'active_couriers' => ['shipping', 'json'],
            'packaging_weight_grams' => ['shipping', 'integer'],
            'extra_packing_fee' => ['shipping', 'integer'],
            'insurance_rate_percent' => ['shipping', 'float'],
            'insurance_min_fee' => ['shipping', 'integer'],
            'free_shipping_min_subtotal' => ['shipping', 'integer'],
            'free_shipping_max_subsidy' => ['shipping', 'integer'],
            'pickup_enabled' => ['shipping', 'boolean'],
            'payment_gateway_enabled' => ['payment', 'boolean'],
            'payment_manual_enabled' => ['payment', 'boolean'],
            'manual_bank_name' => ['payment', 'string'],
            'manual_bank_account_number' => ['payment', 'string'],
            'manual_bank_account_holder' => ['payment', 'string'],
            'manual_payment_instructions' => ['payment', 'string'],
            'payment_expiry_hours_va' => ['payment', 'integer'],
            'payment_expiry_hours_qris' => ['payment', 'integer'],
            'gateway_fee_bearer' => ['payment', 'string'],
            'gateway_fee_flat' => ['payment', 'integer'],
            'warranty_start_trigger' => ['warranty', 'string'],
            'default_store_warranty_months' => ['warranty', 'integer'],
            'unit_min_photos' => ['warranty', 'integer'],
            'require_serial_on_new_laptops' => ['warranty', 'boolean'],
            'notify_store_on_order_received' => ['notification', 'boolean'],
            'notify_customer_on_order_received' => ['notification', 'boolean'],
            'order_notification_emails' => ['notification', 'json'],
            'qrisly_qris_id' => ['payment', 'string'],
            'qrisly_label' => ['payment', 'string'],
            'qrisly_static_qris_image' => ['payment', 'string'],
        ];

        foreach ($mapping as $key => [$group, $type]) {
            if (array_key_exists($key, $state)) {
                Setting::setValue($key, $state[$key], $group, $type);
            }
        }

        $uploadedQrisPath = is_string($state['qrisly_static_qris_image'] ?? null)
            ? $state['qrisly_static_qris_image']
            : '';

        if ($uploadedQrisPath !== '' && ($uploadedQrisPath !== $previousQrisImage || blank($state['qrisly_qris_id'] ?? null))) {
            $this->registerStaticQrisWithQrisly(
                diskPath: $uploadedQrisPath,
                label: (string) ($state['qrisly_label'] ?: $state['store_name'] ?: 'Andixi Laptop'),
            );
        }

        $this->mount();

        Notification::make()
            ->title('Pengaturan toko berhasil disimpan')
            ->success()
            ->send();
    }

    private function registerStaticQrisWithQrisly(string $diskPath, string $label): void
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($diskPath)) {
            return;
        }

        try {
            $result = app(QrislyPaymentGateway::class)->uploadStaticQris(
                filePath: $disk->path($diskPath),
                name: $label,
            );

            Setting::setValue('qrisly_qris_id', $result['qris_id'], 'payment', 'string');
            if ($result['merchant_name'] !== null) {
                Setting::setValue('qrisly_merchant_name', $result['merchant_name'], 'payment', 'string');
            }

            Notification::make()
                ->title('QRIS statis berhasil didaftarkan ke QRISLY')
                ->body("qris_id: {$result['qris_id']}")
                ->success()
                ->send();
        } catch (Throwable $exception) {
            Notification::make()
                ->title('Gagal mendaftarkan QRIS ke QRISLY')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
    }
}
