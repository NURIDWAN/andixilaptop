<?php

namespace App\Filament\Resources\Banners\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Konten Banner')
                    ->columns(2)
                    ->schema([
                        Select::make('position')
                            ->label('Posisi Tampil')
                            ->options([
                                'home_hero' => 'Hero Beranda',
                                'home_cta' => 'CTA Banner Beranda',
                                'store_hero' => 'Hero Toko Online',
                            ])
                            ->default('home_hero')
                            ->required(),
                        TextInput::make('badge')
                            ->label('Badge Atas (Opsional)')
                            ->placeholder('Service Center & Toko Laptop Bergaransi'),
                        TextInput::make('title')
                            ->label('Judul Utama')
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('subtitle')
                            ->label('Subjudul / Deskripsi')
                            ->rows(2)
                            ->columnSpanFull(),
                        TextInput::make('cta_label')
                            ->label('Teks Tombol Utama')
                            ->placeholder('Booking Service'),
                        TextInput::make('cta_url')
                            ->label('URL Tombol Utama')
                            ->placeholder('/kontak'),
                        TextInput::make('secondary_cta_label')
                            ->label('Teks Tombol Sekunder')
                            ->placeholder('Lihat Workshop / Buka Toko Online'),
                        TextInput::make('secondary_cta_url')
                            ->label('URL Tombol Sekunder')
                            ->placeholder('/toko'),
                        TextInput::make('trust_text')
                            ->label('Badge Kepercayaan Bawah (Opsional)')
                            ->placeholder('4.9★ Ulasan Pelanggan · Garansi Resmi & Toko · Pasti ORI')
                            ->columnSpanFull(),
                    ]),

                Section::make('Gambar & Penjadwalan')
                    ->columns(2)
                    ->schema([
                        TextInput::make('image_path')
                            ->label('Path/URL Gambar (atau unggah di sebelah)')
                            ->placeholder('/images/template/tpl-01-0eb0108b8f.png'),
                        FileUpload::make('uploaded_image')
                            ->label('Unggah Gambar Baru')
                            ->disk('public')
                            ->directory('banners')
                            ->image(),
                        TextInput::make('sort_order')
                            ->label('Urutan')
                            ->required()
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->required(),
                        DateTimePicker::make('starts_at')
                            ->label('Mulai Tayang'),
                        DateTimePicker::make('ends_at')
                            ->label('Selesai Tayang'),
                    ]),
            ]);
    }
}
