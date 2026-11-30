<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="save" class="space-y-4">
            {{ $this->form }}

            <div class="flex flex-wrap items-center gap-3">
                <x-filament::button type="submit" color="primary">
                    Simpan Pengaturan
                </x-filament::button>

                <x-filament::button type="button" color="info" wire:click="syncAccounts" wire:loading.attr="disabled">
                    Sinkronkan Akun Sosial
                </x-filament::button>

                <x-filament::button type="button" color="gray" wire:click="registerWebhook" wire:loading.attr="disabled">
                    Daftarkan Webhook ({{ route('webhooks.tebar') }})
                </x-filament::button>
            </div>
        </form>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Akun Media Sosial Terhubung</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Daftar akun yang disinkronkan dari Tebar (<code class="text-xs">GET /v1/accounts</code>).
                    </p>
                </div>
                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    {{ $this->accounts->count() }} Akun
                </span>
            </div>

            @if ($this->accounts->isEmpty())
                <div class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500 dark:border-gray-700">
                    Belum ada akun media sosial tersinkron. Simpan API Key Tebar lalu klik <strong>Sinkronkan Akun Sosial</strong>.
                </div>
            @else
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->accounts as $account)
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                            <div class="flex min-w-0 items-center gap-3">
                                @if ($account->avatar_url)
                                    <img src="{{ $account->avatar_url }}" alt="{{ $account->display_name }}" class="h-10 w-10 rounded-full object-cover" />
                                @else
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-50 text-xs font-bold text-primary-600 uppercase">
                                        {{ substr($account->platform, 0, 2) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ $account->display_name ?: ($account->username ? '@'.$account->username : $account->external_id) }}
                                    </div>
                                    <div class="truncate text-xs text-gray-500">
                                        {{ ucfirst($account->platform) }}
                                        @if ($account->username)
                                            · {{ '@'.$account->username }}
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $account->isActive() ? 'bg-success-50 text-success-700' : 'bg-danger-50 text-danger-700' }}">
                                {{ $account->isActive() ? 'Aktif' : ucfirst($account->status) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
