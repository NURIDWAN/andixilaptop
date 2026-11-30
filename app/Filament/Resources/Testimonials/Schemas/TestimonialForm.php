<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Data Testimoni')
                    ->columns(2)
                    ->schema([
                        TextInput::make('customer_name')
                            ->label('Nama Pelanggan')
                            ->required(),
                        TextInput::make('customer_role')
                            ->label('Pekerjaan / Profil')
                            ->default(null),
                        TextInput::make('product_bought')
                            ->label('Produk yang Dibeli')
                            ->default(null),
                        TextInput::make('rating')
                            ->label('Rating (1-5)')
                            ->required()
                            ->numeric()
                            ->default(5),
                        Textarea::make('content')
                            ->label('Isi Testimoni')
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Pengaturan Tampilan')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_featured')
                            ->label('Tampilkan sebagai Unggulan')
                            ->required(),
                        Toggle::make('is_published')
                            ->label('Terbitkan')
                            ->required(),
                    ]),
            ]);
    }
}
