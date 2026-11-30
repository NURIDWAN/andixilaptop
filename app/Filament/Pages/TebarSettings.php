<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\SocialAccount;
use App\Services\Marketing\MarketingPublicationService;
use App\Services\Marketing\TebarApiClient;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Throwable;
use UnitEnum;

class TebarSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static ?string $navigationLabel = 'Pengaturan Integrasi';

    protected static ?string $title = 'Pengaturan Integrasi API Tebar';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan & Akses';

    protected static ?int $navigationSort = 100;

    protected string $view = 'filament.pages.tebar-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            UserRole::Owner->value,
            UserRole::Admin->value,
            UserRole::ContentStaff->value,
        ]);
    }

    public function mount(TebarApiClient $tebarClient): void
    {
        $this->form->fill([
            'tebar_api_key' => '',
            'tebar_profile_id' => $tebarClient->resolveProfileId(),
            'tebar_webhook_secret' => '',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $tebarClient = app(TebarApiClient::class);

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Kredensial API Tebar (docs.tebar.app/api)')
                    ->description('API Key dan Webhook Secret disimpan terenkripsi di server dan tidak pernah dikirim ke frontend.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('tebar_api_key')
                            ->label('Tebar API Key')
                            ->password()
                            ->revealable()
                            ->placeholder($tebarClient->isConfigured() ? '•••••••••••••••• (Sudah dikonfigurasi)' : 'tb_live_...')
                            ->helperText('Kosongkan jika ingin tetap menggunakan API Key yang sudah tersimpan atau dari .env.'),
                        TextInput::make('tebar_profile_id')
                            ->label('Tebar Profile ID (Opsional)')
                            ->placeholder('UUID profile jika menggunakan multi-profile')
                            ->helperText('Dikirim melalui header X-Tebar-Profile bila diisi.'),
                        TextInput::make('tebar_webhook_secret')
                            ->label('Webhook Secret (Opsional)')
                            ->password()
                            ->revealable()
                            ->placeholder($tebarClient->resolveWebhookSecret() !== '' ? '•••••••••••••••• (Sudah dikonfigurasi)' : 'whsec_...')
                            ->helperText('Otomatis terisi saat Anda menekan tombol Daftarkan Webhook.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        if (filled($state['tebar_api_key'] ?? null)) {
            Setting::setValue(
                'tebar_api_key',
                Crypt::encryptString(trim((string) $state['tebar_api_key'])),
                'marketing',
                'string',
            );
        }

        Setting::setValue(
            'tebar_profile_id',
            trim((string) ($state['tebar_profile_id'] ?? '')),
            'marketing',
            'string',
        );

        if (filled($state['tebar_webhook_secret'] ?? null)) {
            Setting::setValue(
                'tebar_webhook_secret',
                Crypt::encryptString(trim((string) $state['tebar_webhook_secret'])),
                'marketing',
                'string',
            );
        }

        $this->mount(app(TebarApiClient::class));

        Notification::make()
            ->title('Pengaturan Tebar berhasil disimpan')
            ->success()
            ->send();
    }

    public function syncAccounts(MarketingPublicationService $publicationService): void
    {
        try {
            $count = $publicationService->syncSocialAccounts();

            Notification::make()
                ->title("Berhasil menyinkronkan {$count} akun media sosial dari Tebar")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal menyinkronkan akun Tebar')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function registerWebhook(TebarApiClient $tebarClient): void
    {
        try {
            $webhookUrl = route('webhooks.tebar');
            $result = $tebarClient->createWebhook($webhookUrl, [
                'account.connected',
                'account.expired',
                'account.disconnected',
                'post.published',
                'post.failed',
            ]);

            if (filled($result['secret'] ?? null)) {
                Setting::setValue(
                    'tebar_webhook_secret',
                    Crypt::encryptString((string) $result['secret']),
                    'marketing',
                    'string',
                );
            }

            Notification::make()
                ->title('Webhook Tebar berhasil didaftarkan')
                ->body("Endpoint: {$webhookUrl}")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal mendaftarkan webhook Tebar')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * @return Collection<int, SocialAccount>
     */
    public function getAccountsProperty(): Collection
    {
        return SocialAccount::query()
            ->orderBy('platform')
            ->orderBy('display_name')
            ->get();
    }
}
