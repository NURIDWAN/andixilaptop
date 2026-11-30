<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Konten Halaman')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul Halaman')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),
                        TextInput::make('slug')
                            ->label('Slug URL (/halaman/{slug})')
                            ->required()
                            ->unique(ignoreRecord: true),
                        RichEditor::make('content')
                            ->label('Isi Halaman')
                            ->required()
                            ->columnSpanFull(),
                        Toggle::make('is_published')
                            ->label('Terbitkan')
                            ->default(true)
                            ->required(),
                        Toggle::make('show_in_footer')
                            ->label('Tampilkan Tautan di Footer')
                            ->default(true),
                        DateTimePicker::make('published_at')
                            ->label('Tanggal Terbit'),
                    ]),

                Section::make('Pengaturan SEO')
                    ->columns(2)
                    ->schema([
                        TextInput::make('seo_title')
                            ->label('Meta Title')
                            ->maxLength(255),
                        TextInput::make('seo_description')
                            ->label('Meta Description')
                            ->maxLength(500),
                    ]),
            ]);
    }
}
