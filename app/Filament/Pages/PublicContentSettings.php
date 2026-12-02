<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Banner;
use App\Models\Setting;
use App\Services\Content\PublicContentService;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PublicContentSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Konten Halaman Publik';

    protected static ?string $title = 'Konten Halaman Publik (CMS)';

    protected static string|UnitEnum|null $navigationGroup = 'Konten & Blog';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.public-content-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            UserRole::Owner->value,
            UserRole::Admin->value,
            UserRole::ContentStaff->value,
        ]);
    }

    public function mount(): void
    {
        $state = [];
        foreach (PublicContentService::definitions() as $key => [$type, $default]) {
            $state[$key] = Setting::getValue($key, $default);
        }

        if (Setting::query()->where('key', 'cms_home_hero_title')->doesntExist()) {
            $heroBanner = Banner::query()->where('position', 'home_hero')->where('is_active', true)->first();
            if ($heroBanner) {
                $state['cms_home_hero_badge'] = $heroBanner->badge ?? $state['cms_home_hero_badge'];
                $state['cms_home_hero_title'] = $heroBanner->title ?? $state['cms_home_hero_title'];
                $state['cms_home_hero_subtitle'] = $heroBanner->subtitle ?? $state['cms_home_hero_subtitle'];
                $state['cms_home_hero_cta_label'] = $heroBanner->cta_label ?? $state['cms_home_hero_cta_label'];
                $state['cms_home_hero_cta_url'] = $heroBanner->cta_url ?? $state['cms_home_hero_cta_url'];
                $state['cms_home_hero_trust_text'] = $heroBanner->trust_text ?? $state['cms_home_hero_trust_text'];
                $state['cms_home_hero_image'] = $heroBanner->image_path ?? $state['cms_home_hero_image'];
            }
        }

        $aboutImages = is_array($state['cms_home_about_images'] ?? null) ? $state['cms_home_about_images'] : [];
        $state['cms_home_about_image_1'] = $aboutImages['image_1'] ?? '/images/template/tpl-03-9af718b2c5.png';
        $state['cms_home_about_image_2'] = $aboutImages['image_2'] ?? '/images/template/tpl-04-e2f63cd601.png';
        $state['cms_home_about_image_3'] = $aboutImages['image_3'] ?? '/images/template/tpl-05-7975f4a054.png';

        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('PublicContentTabs')
                    ->tabs([
                        Tab::make('Beranda')
                            ->schema([
                                Section::make('Hero Section Beranda')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('cms_home_hero_badge')->label('Badge Hero'),
                                        TextInput::make('cms_home_hero_trust_text')->label('Teks Kepercayaan (Bawah Tombol)'),
                                        TextInput::make('cms_home_hero_title')->label('Judul Hero')->required()->columnSpanFull(),
                                        Textarea::make('cms_home_hero_subtitle')->label('Subjudul Hero')->rows(3)->columnSpanFull(),
                                        TextInput::make('cms_home_hero_cta_label')->label('Teks Tombol Utama')->required(),
                                        TextInput::make('cms_home_hero_cta_url')->label('URL Tombol Utama')->required(),
                                        TextInput::make('cms_home_hero_secondary_cta_label')->label('Teks Tombol Kedua')->required(),
                                        TextInput::make('cms_home_hero_secondary_cta_url')->label('URL Tombol Kedua')->required(),
                                        TextInput::make('cms_home_hero_image')->label('Path/URL Gambar Hero'),
                                        FileUpload::make('cms_home_hero_image_upload')->label('Unggah Gambar Hero Baru')->disk('public')->directory('cms')->image(),
                                    ]),

                                Section::make('3 Kartu Highlight Cepat')
                                    ->schema([
                                        Repeater::make('cms_home_quick_highlights')
                                            ->label('Kartu Highlight')
                                            ->schema([
                                                Select::make('icon')
                                                    ->label('Ikon')
                                                    ->options([
                                                        'wrench' => 'Servis (Kunci Pas)',
                                                        'cpu' => 'Upgrade (CPU)',
                                                        'shopping-bag' => 'Toko (Tas Belanja)',
                                                        'shield-check' => 'Garansi (Perisai)',
                                                    ])
                                                    ->default('wrench')
                                                    ->required(),
                                                TextInput::make('title')->label('Judul')->required(),
                                                TextInput::make('href')->label('Tautan URL')->required(),
                                                Textarea::make('description')->label('Deskripsi')->rows(2)->required()->columnSpanFull(),
                                            ])
                                            ->columns(3)
                                            ->maxItems(3),
                                    ]),

                                Section::make('Seksi Tentang Kami & Statistik')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('cms_home_about_badge')->label('Badge')->required(),
                                        TextInput::make('cms_home_about_title')->label('Judul')->required(),
                                        Textarea::make('cms_home_about_description')->label('Deskripsi')->rows(3)->required()->columnSpanFull(),
                                        TextInput::make('cms_home_about_exp_value')->label('Angka Pengalaman')->required(),
                                        TextInput::make('cms_home_about_exp_label')->label('Label Pengalaman')->required(),
                                        TextInput::make('cms_home_about_image_1')->label('Path/URL Foto 1'),
                                        FileUpload::make('cms_home_about_image_1_upload')->label('Unggah Foto Baru 1')->disk('public')->directory('cms')->image(),
                                        TextInput::make('cms_home_about_image_2')->label('Path/URL Foto 2'),
                                        FileUpload::make('cms_home_about_image_2_upload')->label('Unggah Foto Baru 2')->disk('public')->directory('cms')->image(),
                                        TextInput::make('cms_home_about_image_3')->label('Path/URL Foto 3'),
                                        FileUpload::make('cms_home_about_image_3_upload')->label('Unggah Foto Baru 3')->disk('public')->directory('cms')->image(),
                                        Repeater::make('cms_home_about_badges')
                                            ->label('Chip Keunggulan')
                                            ->schema([
                                                TextInput::make('label')->label('Teks Chip')->required(),
                                            ])
                                            ->columnSpanFull(),
                                        Repeater::make('cms_home_stats')
                                            ->label('4 Kartu Statistik')
                                            ->schema([
                                                TextInput::make('value')->label('Angka')->required(),
                                                TextInput::make('label')->label('Keterangan')->required(),
                                            ])
                                            ->columns(2)
                                            ->maxItems(4)
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Seksi Layanan, Toko, Visi Misi & Lokasi')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('cms_home_services_badge')->label('Badge Layanan')->required(),
                                        TextInput::make('cms_home_services_title')->label('Judul Layanan')->required(),
                                        TextInput::make('cms_home_store_title')->label('Judul Preview Toko')->required(),
                                        TextInput::make('cms_home_store_subtitle')->label('Subjudul Preview Toko')->required(),
                                        TextInput::make('cms_home_vision_title')->label('Judul Visi & Misi')->required(),
                                        TextInput::make('cms_home_vision_image')->label('Path/URL Foto Visi & Misi'),
                                        FileUpload::make('cms_home_vision_image_upload')->label('Unggah Foto Visi & Misi Baru')->disk('public')->directory('cms')->image(),
                                        Repeater::make('cms_home_vision_items')
                                            ->label('Poin Visi & Misi')
                                            ->schema([
                                                TextInput::make('text')->label('Poin')->required(),
                                            ])
                                            ->columnSpanFull(),
                                        TextInput::make('cms_home_reviews_title')->label('Judul Blok Ulasan')->required(),
                                        TextInput::make('cms_home_reviews_subtitle')->label('Subjudul Blok Ulasan')->required(),
                                        TextInput::make('cms_home_trustindex_id')
                                            ->label('ID / Script Widget Trustindex')
                                            ->placeholder('5de8d5d862379520e3564c4d6b1')
                                            ->helperText('Masukkan ID widget Trustindex (mis. 5de8d5d862379520e3564c4d6b1) atau tempel URL/tag script Trustindex. Kosongkan untuk menyembunyikan widget.')
                                            ->columnSpanFull(),
                                        TextInput::make('cms_home_location_badge')->label('Badge Lokasi')->required(),
                                        TextInput::make('cms_home_location_title')->label('Judul Lokasi')->required(),
                                    ]),
                            ]),

                        Tab::make('Tentang Kami')
                            ->schema([
                                Section::make('Profil, Visi Misi & Kredibilitas')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('cms_about_hero_title')->label('Judul Hero')->required()->columnSpanFull(),
                                        Textarea::make('cms_about_hero_subtitle')->label('Subjudul Hero')->rows(2)->required()->columnSpanFull(),
                                        TextInput::make('cms_about_hero_image')->label('Path/URL Gambar Hero'),
                                        FileUpload::make('cms_about_hero_image_upload')->label('Unggah Gambar Hero Baru')->disk('public')->directory('cms')->image(),
                                        TextInput::make('cms_about_workshop_image')->label('Path/URL Foto Workshop'),
                                        FileUpload::make('cms_about_workshop_image_upload')->label('Unggah Foto Workshop Baru')->disk('public')->directory('cms')->image(),
                                        Textarea::make('cms_about_history')->label('Sejarah / Profil Toko')->rows(3)->columnSpanFull(),
                                        TextInput::make('cms_about_vision_title')->label('Judul Visi & Misi')->required(),
                                        TextInput::make('cms_about_legal_title')->label('Judul Kartu Lokasi & Legalitas')->required(),
                                        Repeater::make('cms_about_vision_items')
                                            ->label('Daftar Visi & Misi')
                                            ->schema([
                                                TextInput::make('text')->label('Poin')->required(),
                                            ])
                                            ->columnSpanFull(),
                                        Repeater::make('cms_about_highlights')
                                            ->label('Kartu Keunggulan & Tim')
                                            ->schema([
                                                Select::make('icon')
                                                    ->label('Ikon')
                                                    ->options([
                                                        'shield-check' => 'Perisai QC',
                                                        'users' => 'Tim',
                                                        'award' => 'Penghargaan',
                                                    ])
                                                    ->default('shield-check'),
                                                TextInput::make('title')->label('Judul')->required(),
                                                Textarea::make('description')->label('Deskripsi')->rows(2)->required()->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Halaman Layanan')
                            ->schema([
                                Section::make('Hero & Alur Pengerjaan')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('cms_services_hero_badge')->label('Badge Hero')->required(),
                                        TextInput::make('cms_services_hero_title')->label('Judul Hero')->required(),
                                        Textarea::make('cms_services_hero_subtitle')->label('Subjudul Hero')->rows(2)->required()->columnSpanFull(),
                                        TextInput::make('cms_services_hero_trust')->label('Teks Trust Badge')->required()->columnSpanFull(),
                                        TextInput::make('cms_services_hero_image')->label('Path/URL Gambar Hero'),
                                        FileUpload::make('cms_services_hero_image_upload')->label('Unggah Gambar Hero Baru')->disk('public')->directory('cms')->image(),
                                        TextInput::make('cms_services_workflow_title')->label('Judul Alur Pengerjaan')->required(),
                                        TextInput::make('cms_services_pricing_title')->label('Judul Tabel Biaya')->required(),
                                        TextInput::make('cms_services_pricing_note')->label('Catatan Kaki Tabel Biaya')->columnSpanFull(),
                                        Repeater::make('cms_services_workflow_steps')
                                            ->label('Langkah Alur Pengerjaan (01-04)')
                                            ->schema([
                                                TextInput::make('number')->label('Nomor')->required(),
                                                TextInput::make('title')->label('Judul')->required(),
                                                Textarea::make('description')->label('Deskripsi')->rows(2)->required()->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Halaman Kontak')
                            ->schema([
                                Section::make('Hero, Kartu Info & Kemudahan Akses')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('cms_contact_hero_badge')->label('Badge Hero')->required(),
                                        TextInput::make('cms_contact_hero_title')->label('Judul Hero')->required(),
                                        Textarea::make('cms_contact_hero_subtitle')->label('Subjudul Hero')->rows(2)->required()->columnSpanFull(),
                                        TextInput::make('cms_contact_whatsapp_note')->label('Subteks Kartu WhatsApp')->required(),
                                        TextInput::make('cms_contact_address_note')->label('Subteks Kartu Alamat')->required(),
                                        TextInput::make('cms_contact_hours_note')->label('Subteks Kartu Jam Operasional')->required(),
                                        TextInput::make('cms_contact_email_note')->label('Subteks Kartu Email')->required(),
                                        TextInput::make('cms_contact_access_title')->label('Judul Blok Kemudahan Akses')->required()->columnSpanFull(),
                                        Repeater::make('cms_contact_access_items')
                                            ->label('Daftar Keunggulan Akses Workshop')
                                            ->schema([
                                                TextInput::make('text')->label('Poin')->required(),
                                            ])
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Toko, Blog & FAQ')
                            ->schema([
                                Section::make('Toko Online')
                                    ->schema([
                                        Repeater::make('cms_catalog_trust_badges')
                                            ->label('Trust Badges di Halaman Toko')
                                            ->schema([
                                                Select::make('icon')
                                                    ->label('Ikon')
                                                    ->options([
                                                        'shield-check' => 'Perisai QC',
                                                        'truck' => 'Pengiriman',
                                                        'credit-card' => 'Pembayaran',
                                                        'wrench' => 'Garansi & Servis',
                                                    ])
                                                    ->default('shield-check')
                                                    ->required(),
                                                TextInput::make('label')->label('Teks Badge')->required(),
                                            ])
                                            ->columns(2),
                                    ]),

                                Section::make('Halaman Blog')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('cms_blog_hero_badge')->label('Badge Blog')->required(),
                                        TextInput::make('cms_blog_hero_title')->label('Judul Blog')->required(),
                                        Textarea::make('cms_blog_hero_subtitle')->label('Subjudul Blog')->rows(2)->required()->columnSpanFull(),
                                    ]),

                                Section::make('Halaman FAQ & Garansi')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('cms_faq_hero_badge')->label('Badge FAQ')->required(),
                                        TextInput::make('cms_faq_hero_title')->label('Judul FAQ')->required(),
                                        Textarea::make('cms_faq_hero_subtitle')->label('Subjudul FAQ')->rows(2)->required()->columnSpanFull(),
                                        TextInput::make('cms_faq_cta_title')->label('Judul CTA Cek Garansi')->required(),
                                        TextInput::make('cms_faq_cta_subtitle')->label('Subjudul CTA Cek Garansi')->required(),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        // Apply uploaded images if provided
        $image1 = $this->resolveUploadedOrPath($state['cms_home_about_image_1_upload'] ?? null, $state['cms_home_about_image_1'] ?? null);
        $image2 = $this->resolveUploadedOrPath($state['cms_home_about_image_2_upload'] ?? null, $state['cms_home_about_image_2'] ?? null);
        $image3 = $this->resolveUploadedOrPath($state['cms_home_about_image_3_upload'] ?? null, $state['cms_home_about_image_3'] ?? null);

        $state['cms_home_about_images'] = [
            'image_1' => $image1,
            'image_2' => $image2,
            'image_3' => $image3,
        ];

        $state['cms_home_hero_image'] = $this->resolveUploadedOrPath(
            $state['cms_home_hero_image_upload'] ?? null,
            $state['cms_home_hero_image'] ?? null,
        );
        $state['cms_home_vision_image'] = $this->resolveUploadedOrPath(
            $state['cms_home_vision_image_upload'] ?? null,
            $state['cms_home_vision_image'] ?? null,
        );
        $state['cms_about_hero_image'] = $this->resolveUploadedOrPath(
            $state['cms_about_hero_image_upload'] ?? null,
            $state['cms_about_hero_image'] ?? null,
        );
        $state['cms_about_workshop_image'] = $this->resolveUploadedOrPath(
            $state['cms_about_workshop_image_upload'] ?? null,
            $state['cms_about_workshop_image'] ?? null,
        );
        $state['cms_services_hero_image'] = $this->resolveUploadedOrPath(
            $state['cms_services_hero_image_upload'] ?? null,
            $state['cms_services_hero_image'] ?? null,
        );

        foreach (PublicContentService::definitions() as $key => [$type, $default, $description]) {
            if (array_key_exists($key, $state)) {
                Setting::setValue($key, $state[$key], 'cms', $type, $description);
            }
        }

        Banner::query()
            ->where('position', 'home_hero')
            ->where('is_active', true)
            ->update([
                'badge' => $state['cms_home_hero_badge'] ?? null,
                'title' => $state['cms_home_hero_title'] ?? null,
                'subtitle' => $state['cms_home_hero_subtitle'] ?? null,
                'cta_label' => $state['cms_home_hero_cta_label'] ?? null,
                'cta_url' => $state['cms_home_hero_cta_url'] ?? null,
                'secondary_cta_label' => $state['cms_home_hero_secondary_cta_label'] ?? null,
                'secondary_cta_url' => $state['cms_home_hero_secondary_cta_url'] ?? null,
                'trust_text' => $state['cms_home_hero_trust_text'] ?? null,
            ]);

        // Refresh form paths so newly uploaded images show immediately
        $this->mount();

        Notification::make()
            ->title('Konten halaman publik berhasil disimpan')
            ->success()
            ->send();
    }

    private function resolveUploadedOrPath(mixed $uploaded, ?string $fallbackPath): string
    {
        if (is_array($uploaded)) {
            $first = reset($uploaded);
            if (is_string($first) && $first !== '') {
                return $first;
            }
        } elseif (is_string($uploaded) && $uploaded !== '') {
            return $uploaded;
        }

        $path = trim((string) $fallbackPath);

        return $path !== '' ? $path : '/images/template/tpl-03-9af718b2c5.png';
    }
}
