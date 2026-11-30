<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Informasi Kategori')
                    ->columns(2)
                    ->schema([
                        Select::make('parent_id')
                            ->label('Kategori Induk')
                            ->relationship('parent', 'name')
                            ->default(null),
                        TextInput::make('name')
                            ->label('Nama Kategori')
                            ->required(),
                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->required(),
                        TextInput::make('sort_order')
                            ->label('Urutan Tampil')
                            ->required()
                            ->numeric()
                            ->default(0),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->default(null)
                            ->columnSpanFull(),
                        Textarea::make('spec_template')
                            ->label('Template Spesifikasi')
                            ->default(null)
                            ->columnSpanFull(),
                    ]),

                Section::make('Pengaturan SEO')
                    ->columns(2)
                    ->schema([
                        TextInput::make('seo_title')
                            ->label('Meta Title')
                            ->default(null),
                        TextInput::make('seo_description')
                            ->label('Meta Description')
                            ->default(null),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->required(),
                    ]),
            ]);
    }
}
