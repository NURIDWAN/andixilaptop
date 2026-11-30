<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Enums\PostStatus;
use App\Enums\UserRole;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Sampul Artikel')
                    ->schema([
                        FileUpload::make('featured_image_upload')
                            ->label('Foto Sampul')
                            ->image()
                            ->disk('public')
                            ->directory('posts')
                            ->maxFiles(1)
                            ->maxSize(5120),
                    ]),

                Section::make('Konten Artikel')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul Artikel')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),
                        TextInput::make('slug')
                            ->label('Permalink / Slug')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('author_id')
                            ->label('Penulis')
                            ->relationship('author', 'name')
                            ->default(fn () => Auth::id())
                            ->required(),
                        Select::make('status')
                            ->label('Status Publikasi')
                            ->options(PostStatus::class)
                            ->default(PostStatus::Draft->value)
                            ->disableOptionWhen(function (string $value): bool {
                                $user = Auth::user();
                                if (! $user) {
                                    return false;
                                }

                                if (in_array($value, [PostStatus::Published->value, PostStatus::Scheduled->value], true)) {
                                    return ! $user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]);
                                }

                                return false;
                            })
                            ->required(),
                        DateTimePicker::make('published_at')
                            ->label('Jadwal / Tanggal Terbit'),
                        Toggle::make('is_sticky')
                            ->label('Artikel Unggulan (Sticky di Beranda)'),
                        Select::make('categories')
                            ->label('Kategori')
                            ->relationship('categories', 'name')
                            ->multiple()
                            ->preload(),
                        Select::make('tags')
                            ->label('Tag')
                            ->relationship('tags', 'name')
                            ->multiple()
                            ->preload(),
                        Select::make('products')
                            ->label('Produk Terkait dalam Artikel (BL-13)')
                            ->relationship('products', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                        Textarea::make('excerpt')
                            ->label('Ringkasan (Otomatis jika dikosongkan)')
                            ->rows(2)
                            ->columnSpanFull(),
                        RichEditor::make('content')
                            ->label('Isi Artikel')
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Pengaturan SEO Artikel (BL-08)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('seo_title')->label('Meta Title')->maxLength(255),
                        TextInput::make('seo_description')->label('Meta Description')->maxLength(500),
                        TextInput::make('canonical_url')->label('Canonical URL')->url(),
                        Toggle::make('noindex')->label('Noindex (Jangan Indeks Google)'),
                        Toggle::make('allow_comments')->label('Aktifkan Komentar'),
                    ]),
            ]);
    }
}
