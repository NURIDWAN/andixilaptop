<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Toggle;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use UnitEnum;

class McpSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'MCP Artikel';

    protected static ?string $title = 'Pengaturan MCP Artikel';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan & Akses';

    protected static ?int $navigationSort = 101;

    protected string $view = 'filament.pages.mcp-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            UserRole::Owner->value,
            UserRole::Admin->value,
        ]);
    }

    public function mount(): void
    {
        $this->form->fill([
            'token' => '',
            'write_enabled' => Setting::getValue('mcp_articles_write_enabled', false),
            'actor_id' => Setting::getValue('mcp_articles_actor_id', config('services.mcp.articles_actor_id', '')),
            'configured' => filled(Setting::getValue('mcp_articles_http_token')),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Akses Claude MCP')
                ->description('Token disimpan terenkripsi di database. Token tidak pernah ditampilkan kembali setelah disimpan.')
                ->schema([
                    TextInput::make('token')
                        ->label('Token baru')
                        ->password()
                        ->revealable()
                        ->helperText('Kosongkan untuk mempertahankan token saat ini. Buat token minimal 64 karakter acak.'),
                    TextInput::make('actor_id')
                        ->label('ID user actor Laravel')
                        ->numeric()
                        ->required(fn (callable $get): bool => (bool) $get('write_enabled'))
                        ->helperText('Wajib diisi saat write diaktifkan. User harus memiliki role owner atau admin.'),
                    Toggle::make('write_enabled')
                        ->label('Izinkan Claude mengubah artikel')
                        ->helperText('Nonaktifkan untuk mode baca saja. Aktifkan hanya jika token dibatasi dan actor admin sudah benar.'),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        if (filled($state['token'] ?? null)) {
            Setting::setValue(
                'mcp_articles_http_token',
                Crypt::encryptString(trim((string) $state['token'])),
                'mcp',
                'encrypted',
                'Encrypted MCP HTTP bearer token',
            );
        }

        Setting::setValue('mcp_articles_write_enabled', (bool) ($state['write_enabled'] ?? false), 'mcp', 'boolean');
        Setting::setValue('mcp_articles_actor_id', (int) ($state['actor_id'] ?? 0), 'mcp', 'integer');

        $this->mount();

        Notification::make()->title('Pengaturan MCP berhasil disimpan')->success()->send();
    }
}
