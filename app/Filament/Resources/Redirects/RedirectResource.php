<?php

namespace App\Filament\Resources\Redirects;

use App\Enums\UserRole;
use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Redirects\Pages\ListRedirects;
use App\Models\Redirect;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $navigationLabel = 'Pengalihan URL (301)';

    protected static ?string $modelLabel = 'Pengalihan URL';

    protected static ?string $pluralModelLabel = 'Pengalihan URL (301)';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan & Akses';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            UserRole::Owner->value,
            UserRole::Admin->value,
            UserRole::ContentStaff->value,
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Aturan Pengalihan URL (SE-08)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('source_path')
                            ->label('Path Asal')
                            ->placeholder('/blog/artikel-lama')
                            ->required()
                            ->unique(ignoreRecord: true),
                        TextInput::make('target_path')
                            ->label('Path / URL Tujuan')
                            ->placeholder('/blog/artikel-baru')
                            ->required(),
                        Select::make('status_code')
                            ->label('Kode Status HTTP')
                            ->options([
                                301 => '301 Permanent Redirect',
                                302 => '302 Temporary Redirect',
                            ])
                            ->default(301)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('source_path')->label('Path Asal')->searchable(),
                TextColumn::make('target_path')->label('Tujuan')->searchable(),
                TextColumn::make('status_code')->label('Kode')->badge(),
                TextColumn::make('hits')->label('Hit')->numeric()->sortable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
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
            'index' => ListRedirects::route('/'),
            'create' => CreateRedirect::route('/create'),
            'edit' => EditRedirect::route('/{record}/edit'),
        ];
    }
}
