<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\EditContactMessage;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $navigationLabel = 'Pesan Kontak';

    protected static ?string $modelLabel = 'Pesan Kontak';

    protected static ?string $pluralModelLabel = 'Pesan Kontak';

    protected static string|UnitEnum|null $navigationGroup = 'Konten & Blog';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Detail Pesan Masuk')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label('Nama')->disabled(),
                        TextInput::make('phone')->label('WhatsApp / Telepon')->disabled(),
                        TextInput::make('email')->label('Email')->disabled(),
                        TextInput::make('service_method')->label('Metode Layanan')->disabled(),
                        TextInput::make('subject')->label('Subjek')->disabled()->columnSpanFull(),
                        Textarea::make('message')->label('Isi Pesan')->disabled()->rows(4)->columnSpanFull(),
                    ]),

                Section::make('Tindak Lanjut Admin')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'new' => 'Baru',
                                'in_progress' => 'Diproses',
                                'replied' => 'Sudah Dibalas',
                                'closed' => 'Selesai',
                            ])
                            ->default('new')
                            ->required(),
                        Textarea::make('admin_notes')
                            ->label('Catatan Internal')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Pengirim')->searchable(),
                TextColumn::make('phone')->label('WhatsApp')->searchable(),
                TextColumn::make('subject')->label('Subjek')->limit(35)->searchable(),
                TextColumn::make('service_method')->label('Metode')->placeholder('-'),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('created_at')->label('Diterima')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'new' => 'Baru',
                        'in_progress' => 'Diproses',
                        'replied' => 'Sudah Dibalas',
                        'closed' => 'Selesai',
                    ]),
            ])
            ->recordActions([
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
            'index' => ListContactMessages::route('/'),
            'edit' => EditContactMessage::route('/{record}/edit'),
        ];
    }
}
