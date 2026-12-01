<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <x-filament::section class="mt-6" heading="Koneksi Claude dan ChatGPT" description="Gunakan URL MCP di bawah saat menambahkan konektor. OAuth akan mengarahkan ke halaman login dan persetujuan secara otomatis.">
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" readonly value="{{ url('/mcp/app') }}" onclick="this.select()" />
                    </x-filament::input.wrapper>
                    <p class="mt-1 text-sm text-gray-500">Server URL / MCP endpoint</p>
                </div>
                <div>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" readonly value="{{ url('/.well-known/oauth-authorization-server') }}" onclick="this.select()" />
                    </x-filament::input.wrapper>
                    <p class="mt-1 text-sm text-gray-500">OAuth discovery URL</p>
                </div>
                <div>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" readonly value="{{ url('/oauth/authorize') }}" onclick="this.select()" />
                    </x-filament::input.wrapper>
                    <p class="mt-1 text-sm text-gray-500">Authorization URL</p>
                </div>
                <div>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" readonly value="{{ url('/oauth/token') }}" onclick="this.select()" />
                    </x-filament::input.wrapper>
                    <p class="mt-1 text-sm text-gray-500">Token URL</p>
                </div>
                <div>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" readonly value="{{ url('/oauth/register') }}" onclick="this.select()" />
                    </x-filament::input.wrapper>
                    <p class="mt-1 text-sm text-gray-500">Registration URL (DCR)</p>
                </div>
            </div>
            <div class="mt-5 flex flex-wrap gap-3">
                <x-filament::button
                    tag="a"
                    href="https://claude.ai/settings/connectors"
                    target="_blank"
                    rel="noopener noreferrer"
                    icon="heroicon-m-arrow-top-right-on-square"
                >
                    Hubungkan ke Claude
                </x-filament::button>
                <x-filament::button
                    tag="a"
                    href="https://chatgpt.com/"
                    target="_blank"
                    rel="noopener noreferrer"
                    color="gray"
                    icon="heroicon-m-arrow-top-right-on-square"
                >
                    Hubungkan ke ChatGPT
                </x-filament::button>
            </div>
            <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">Tombol membuka halaman konektor resmi. Di sana gunakan Server URL di atas, pilih OAuth, lalu izinkan akses saat diminta. Redirect OAuth, state, dan PKCE dibuat otomatis oleh platform.</p>
        </x-filament::section>

        <div class="mt-6 flex justify-end">
            <x-filament::button type="submit">
                Simpan pengaturan
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
