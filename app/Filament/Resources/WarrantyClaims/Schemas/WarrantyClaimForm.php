<?php

namespace App\Filament\Resources\WarrantyClaims\Schemas;

use App\Enums\WarrantyClaimStatus;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class WarrantyClaimForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Data Klaim Garansi')
                    ->columns(2)
                    ->schema([
                        TextInput::make('claim_number')
                            ->label('Nomor Klaim')
                            ->default(fn (): string => WarrantyClaim::generateClaimNumber())
                            ->disabled()
                            ->dehydrated()
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('warranty_id')
                            ->label('Garansi')
                            ->relationship('warranty', 'warranty_code')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required()
                            ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                if (blank($state) || filled($get('user_id'))) {
                                    return;
                                }

                                $warranty = Warranty::query()->find($state);
                                if ($warranty?->user_id) {
                                    $set('user_id', $warranty->user_id);
                                }
                            }),
                        Select::make('user_id')
                            ->label('Pelanggan')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->default(null),
                        Select::make('status')
                            ->label('Status Klaim')
                            ->options(WarrantyClaimStatus::class)
                            ->default('submitted')
                            ->required(),
                        DateTimePicker::make('resolved_at')
                            ->label('Tanggal Diselesaikan'),
                        Textarea::make('issue_description')
                            ->label('Deskripsi Masalah')
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Penyelesaian')
                    ->schema([
                        Textarea::make('resolution_notes')
                            ->label('Catatan Penyelesaian')
                            ->default(null)
                            ->columnSpanFull(),
                        Textarea::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->default(null)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
