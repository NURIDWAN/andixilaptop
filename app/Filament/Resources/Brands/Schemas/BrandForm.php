<?php

namespace App\Filament\Resources\Brands\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Informasi Merek')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Merek')
                            ->required(),
                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->required(),
                        Textarea::make('description')
                            ->label('Deskripsi')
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
