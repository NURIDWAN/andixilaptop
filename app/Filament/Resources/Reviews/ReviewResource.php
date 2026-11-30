<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\EditReview;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?string $navigationLabel = 'Ulasan Pembeli';

    protected static ?string $modelLabel = 'Ulasan';

    protected static ?string $pluralModelLabel = 'Ulasan Pembeli';

    protected static string|UnitEnum|null $navigationGroup = 'Katalog & Stok';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Moderasi Ulasan Produk')
                    ->columns(2)
                    ->schema([
                        Select::make('product_id')
                            ->label('Produk')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('user_id')
                            ->label('Pembeli')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('rating')
                            ->label('Rating (1-5)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(5)
                            ->required(),
                        TextInput::make('title')
                            ->label('Judul Ulasan'),
                        Textarea::make('body')
                            ->label('Isi Ulasan')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),
                        Toggle::make('is_approved')
                            ->label('Disetujui Tayang di Halaman Produk')
                            ->default(false),
                        DateTimePicker::make('approved_at')
                            ->label('Tanggal Disetujui')
                            ->default(null),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product.name')->label('Produk')->searchable()->limit(30),
                TextColumn::make('user.name')->label('Pembeli')->searchable()->placeholder('Pembeli'),
                TextColumn::make('rating')->label('Rating')->badge(),
                TextColumn::make('body')->label('Ulasan')->limit(45),
                TextColumn::make('is_approved')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Tayang' : 'Menunggu Moderasi')
                    ->color(fn (bool $state): string => $state ? 'success' : 'warning'),
                TextColumn::make('created_at')->label('Tanggal')->dateTime()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_approved')->label('Status Persetujuan'),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('Publish')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Review $record): bool => ! $record->is_approved)
                    ->requiresConfirmation()
                    ->modalHeading('Publish Ulasan')
                    ->modalDescription('Ulasan ini akan langsung ditampilkan di halaman produk.')
                    ->action(function (Review $record): void {
                        $record->update([
                            'is_approved' => true,
                            'approved_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Ulasan berhasil dipublish')
                            ->success()
                            ->send();
                    }),

                Action::make('unpublish')
                    ->label('Sembunyikan')
                    ->icon('heroicon-o-eye-slash')
                    ->color('warning')
                    ->visible(fn (Review $record): bool => (bool) $record->is_approved)
                    ->requiresConfirmation()
                    ->modalHeading('Sembunyikan Ulasan')
                    ->modalDescription('Ulasan ini tidak akan ditampilkan di halaman produk.')
                    ->action(function (Review $record): void {
                        $record->update([
                            'is_approved' => false,
                            'approved_at' => null,
                        ]);

                        Notification::make()
                            ->title('Ulasan disembunyikan')
                            ->warning()
                            ->send();
                    }),

                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReviews::route('/'),
            'edit' => EditReview::route('/{record}/edit'),
        ];
    }
}
