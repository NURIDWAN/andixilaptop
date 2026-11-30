<?php

namespace App\Filament\Resources\Faqs\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Konten FAQ')
                    ->columns(2)
                    ->schema([
                        TextInput::make('category')
                            ->label('Kategori')
                            ->required(),
                        TextInput::make('sort_order')
                            ->label('Urutan')
                            ->required()
                            ->numeric()
                            ->default(0),
                        TextInput::make('question')
                            ->label('Pertanyaan')
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('answer')
                            ->label('Jawaban')
                            ->required()
                            ->columnSpanFull(),
                        Toggle::make('is_published')
                            ->label('Terbitkan')
                            ->required(),
                    ]),
            ]);
    }
}
