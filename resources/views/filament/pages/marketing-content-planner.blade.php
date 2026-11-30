<x-filament-panels::page>
    <div
        x-data="{
            draggingId: null,
            draggingEl: null,
            originParent: null,
            originNextSibling: null,
            dragOverColumn: null,
            dragOverCardId: null,
            dragOverDate: null,
            startDrag(id, el) {
                this.draggingId = id;
                this.draggingEl = el;
                this.originParent = el.parentElement;
                this.originNextSibling = el.nextElementSibling;
            },
            async dropOnColumn(targetStatus, targetIndex = null, targetContainer = null) {
                const id = this.draggingId;
                const el = this.draggingEl;
                const origParent = this.originParent;
                const origNext = this.originNextSibling;
                this.dragOverColumn = null;
                this.dragOverCardId = null;
                this.draggingId = null;
                this.draggingEl = null;

                if (!id || !el) return;

                if (targetStatus === 'published') {
                    await $wire.moveContent(id, targetStatus, targetIndex);
                    return;
                }

                // Optimistic UI move
                if (targetContainer) {
                    if (targetIndex !== null && targetContainer.children[targetIndex]) {
                        targetContainer.insertBefore(el, targetContainer.children[targetIndex]);
                    } else {
                        targetContainer.appendChild(el);
                    }
                }

                const ok = await $wire.moveContent(id, targetStatus, targetIndex);
                if (!ok && origParent) {
                    if (origNext && origNext.parentElement === origParent) {
                        origParent.insertBefore(el, origNext);
                    } else {
                        origParent.appendChild(el);
                    }
                }
            }
        }"
        class="space-y-6"
    >
        {{-- Header Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div>
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Kelola ide konten, draft, penjadwalan, hingga publikasi multi-platform terintegrasi dengan API Tebar.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-filament::button type="button" color="primary" icon="heroicon-o-plus" wire:click="openCreateModal('idea')">
                    Buat Konten
                </x-filament::button>

                <x-filament::button
                    type="button"
                    :color="$viewMode === 'kanban' ? 'info' : 'gray'"
                    icon="heroicon-o-view-columns"
                    wire:click="$set('viewMode', 'kanban')"
                >
                    Kanban
                </x-filament::button>

                <x-filament::button
                    type="button"
                    :color="$viewMode === 'calendar' ? 'info' : 'gray'"
                    icon="heroicon-o-calendar-days"
                    wire:click="$set('viewMode', 'calendar')"
                >
                    Kalender
                </x-filament::button>

                <x-filament::button
                    tag="a"
                    :href="\App\Filament\Pages\TebarSettings::getUrl()"
                    color="gray"
                    icon="heroicon-o-cog-6-tooth"
                >
                    Pengaturan Integrasi
                </x-filament::button>
            </div>
        </div>

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @php
                $summary = $this->summaryCounts;
                $cards = [
                    ['label' => 'Total Konten', 'value' => $summary['total'], 'color' => 'text-gray-900 dark:text-white'],
                    ['label' => 'Ide', 'value' => $summary['idea'], 'color' => 'text-gray-600 dark:text-gray-300'],
                    ['label' => 'Draft', 'value' => $summary['draft'], 'color' => 'text-warning-600'],
                    ['label' => 'Terjadwal', 'value' => $summary['scheduled'], 'color' => 'text-info-600'],
                    ['label' => 'Published', 'value' => $summary['published'], 'color' => 'text-success-600'],
                ];
            @endphp
            @foreach ($cards as $card)
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $card['label'] }}</div>
                    <div class="mt-1 text-2xl font-bold {{ $card['color'] }}">{{ $card['value'] }}</div>
                </div>
            @endforeach
        </div>

        {{-- Filter & Search Bar --}}
        <div class="flex flex-wrap items-center gap-2.5 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari judul atau caption..."
                class="min-w-[200px] flex-1 rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-900 placeholder:text-gray-400 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
            />

            <select wire:model.live="platformFilter" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-900 sm:w-auto sm:min-w-[140px] dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                <option value="">Semua Platform</option>
                @foreach ($this->availablePlatforms as $plat)
                    <option value="{{ $plat }}">{{ ucfirst($plat) }}</option>
                @endforeach
            </select>

            <select wire:model.live="categoryFilter" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-900 sm:w-auto sm:min-w-[140px] dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                <option value="">Semua Kategori</option>
                @foreach ($this->availableCategories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>

            <select wire:model.live="statusFilter" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-900 sm:w-auto sm:min-w-[130px] dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                <option value="">Semua Status</option>
                <option value="idea">Ide</option>
                <option value="draft">Draft</option>
                <option value="scheduled">Schedule</option>
                <option value="published">Publish</option>
            </select>

            <input
                type="date"
                wire:model.live="dateFrom"
                title="Dari tanggal"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-900 sm:w-[140px] dark:border-gray-700 dark:bg-gray-800 dark:text-white"
            />

            <input
                type="date"
                wire:model.live="dateTo"
                title="Sampai tanggal"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-900 sm:w-[140px] dark:border-gray-700 dark:bg-gray-800 dark:text-white"
            />

            <button
                type="button"
                wire:click="resetFilters"
                class="shrink-0 rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
            >
                Reset
            </button>
        </div>

        {{-- KANBAN VIEW --}}
        @if ($viewMode === 'kanban')
            @php
                $columns = [
                    'idea' => ['label' => 'Ideas', 'badge' => 'bg-gray-200 text-gray-800'],
                    'draft' => ['label' => 'Draft', 'badge' => 'bg-warning-100 text-warning-800'],
                    'scheduled' => ['label' => 'Scheduled', 'badge' => 'bg-info-100 text-info-800'],
                    'published' => ['label' => 'Published', 'badge' => 'bg-success-100 text-success-800'],
                ];
                $allItems = $this->filteredContents;
                $platformIcons = [
                    'instagram' => 'IG',
                    'facebook' => 'FB',
                    'tiktok' => 'TT',
                    'youtube' => 'YT',
                    'linkedin' => 'IN',
                    'linkedin_page' => 'IN',
                    'x' => 'X',
                    'threads' => 'TH',
                    'pinterest' => 'PI',
                    'telegram' => 'TG',
                    'discord' => 'DC',
                ];
            @endphp

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                @foreach ($columns as $colKey => $colMeta)
                    @php
                        $colItems = $allItems->filter(fn ($item) => $item->status->value === $colKey)->values();
                    @endphp
                    <div
                        x-on:dragover.prevent="dragOverColumn = '{{ $colKey }}'"
                        x-on:dragleave="if (dragOverColumn === '{{ $colKey }}') dragOverColumn = null"
                        x-on:drop.prevent="dropOnColumn('{{ $colKey }}', null, $refs.colBody_{{ $colKey }})"
                        :class="dragOverColumn === '{{ $colKey }}' ? 'ring-2 ring-primary-500 bg-primary-50/40' : 'bg-gray-50 dark:bg-gray-900/60'"
                        class="flex min-h-[480px] flex-col rounded-xl border border-gray-200 p-3 transition dark:border-gray-700"
                    >
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-2">
                                <span class="truncate text-sm font-bold text-gray-900 dark:text-white">{{ $colMeta['label'] }}</span>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-bold {{ $colMeta['badge'] }}">
                                    {{ $colItems->count() }}
                                </span>
                            </div>
                            <button
                                type="button"
                                wire:click="openCreateModal('{{ $colKey }}')"
                                class="shrink-0 whitespace-nowrap rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                            >
                                + Tambah
                            </button>
                        </div>

                        <div x-ref="colBody_{{ $colKey }}" class="flex-1 space-y-3">
                            @forelse ($colItems as $idx => $item)
                                @php
                                    $thumb = $item->media->first();
                                    $dateDisplay = $item->scheduled_at ?? $item->published_at ?? $item->target_date;
                                    $firstLink = $item->publications->first(fn ($p) => filled($p->permalink))?->permalink;
                                    $pubStatusVal = $item->publication_status->value;
                                    $pubIcon = match ($pubStatusVal) {
                                        'success' => '✓',
                                        'failed' => '✕',
                                        'submitted' => '↗',
                                        'processing' => '⟳',
                                        'cancelled' => '⊘',
                                        default => '•',
                                    };
                                @endphp
                                <div
                                    draggable="{{ $colKey !== 'published' ? 'true' : 'false' }}"
                                    x-on:dragstart="startDrag({{ $item->id }}, $el)"
                                    x-on:dragend="draggingId = null; draggingEl = null; dragOverColumn = null; dragOverCardId = null"
                                    x-on:dragover.prevent.stop="dragOverCardId = {{ $item->id }}; dragOverColumn = '{{ $colKey }}'"
                                    x-on:drop.prevent.stop="dropOnColumn('{{ $colKey }}', {{ $idx }}, $refs.colBody_{{ $colKey }})"
                                    :class="{
                                        'opacity-50 ring-2 ring-primary-400': draggingId === {{ $item->id }},
                                        'border-t-4 border-t-primary-500': dragOverCardId === {{ $item->id }} && draggingId !== {{ $item->id }}
                                    }"
                                    class="{{ $colKey !== 'published' ? 'cursor-grab active:cursor-grabbing' : '' }} rounded-xl border border-gray-200 bg-white p-3 shadow-xs transition hover:shadow-md dark:border-gray-700 dark:bg-gray-800"
                                >
                                    @if ($thumb)
                                        <div class="mb-2.5 overflow-hidden rounded-lg bg-gray-100">
                                            @if ($thumb->media_type === 'video')
                                                <div class="flex h-28 items-center justify-center bg-gray-900 text-xs font-semibold text-white">
                                                    🎬 Video · {{ $thumb->original_name }}
                                                </div>
                                            @else
                                                <img src="{{ $thumb->url() }}" alt="{{ $item->title }}" class="h-28 w-full object-cover" />
                                            @endif
                                        </div>
                                    @endif

                                    <div class="flex items-start justify-between gap-2">
                                        <button
                                            type="button"
                                            wire:click="openDetailDrawer({{ $item->id }})"
                                            class="text-left text-sm font-bold text-gray-900 hover:text-primary-600 dark:text-white"
                                        >
                                            {{ $item->title }}
                                        </button>
                                        @if ($item->category)
                                            <span class="shrink-0 rounded bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                                {{ $item->category }}
                                            </span>
                                        @endif
                                    </div>

                                    @if ($item->caption)
                                        <p class="mt-1 line-clamp-2 text-xs text-gray-500 dark:text-gray-400">
                                            {{ $item->caption }}
                                        </p>
                                    @endif

                                    @if ($item->platforms->isNotEmpty())
                                        <div class="mt-2.5 flex flex-wrap items-center gap-1">
                                            @foreach ($item->platforms as $p)
                                                @php $code = $platformIcons[strtolower($p->platform)] ?? strtoupper(substr($p->platform, 0, 2)); @endphp
                                                <span class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2 py-0.5 text-[10px] font-bold text-primary-700 uppercase">
                                                    <span>{{ $code }}</span>
                                                    <span class="font-normal">{{ $p->platform }}</span>
                                                </span>
                                            @endforeach
                                            <span class="ml-auto text-[10px] font-semibold text-gray-500">
                                                {{ $item->platforms->count() }} Akun
                                            </span>
                                        </div>
                                    @endif

                                    <div class="mt-3 flex items-center justify-between border-t border-gray-100 pt-2 text-[11px] text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                        <span>
                                            {{ $dateDisplay ? $dateDisplay->format('d M H:i') : 'Belum dijadwal' }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 font-semibold {{ $pubStatusVal === 'failed' ? 'text-danger-600 dark:text-danger-400' : ($pubStatusVal === 'success' ? 'text-success-600 dark:text-success-400' : 'text-gray-600 dark:text-gray-300') }}">
                                            <span>{{ $pubIcon }}</span>
                                            <span>{{ $item->publication_status->getLabel() }}</span>
                                        </span>
                                    </div>

                                    @if ($item->last_error)
                                        <div class="mt-2 rounded bg-danger-50 p-1.5 text-[11px] text-danger-700">
                                            {{ \Illuminate\Support\Str::limit($item->last_error, 80) }}
                                        </div>
                                    @endif

                                    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <button type="button" wire:click="openDetailDrawer({{ $item->id }})" class="font-semibold text-primary-600 hover:underline dark:text-primary-400">
                                                Detail
                                            </button>
                                            <button type="button" wire:click="duplicateContent({{ $item->id }})" class="font-semibold text-gray-600 hover:underline dark:text-gray-300">
                                                Duplikasi
                                            </button>
                                            @if ($colKey === 'idea')
                                                <button type="button" wire:click="convertIdeaToDraft({{ $item->id }})" class="font-semibold text-warning-600 hover:underline">
                                                    → Draft
                                                </button>
                                            @elseif ($colKey === 'draft')
                                                <button type="button" wire:click="moveContent({{ $item->id }}, 'scheduled')" class="font-semibold text-info-600 hover:underline">
                                                    → Schedule
                                                </button>
                                            @endif
                                            @if ($pubStatusVal === 'failed')
                                                <button type="button" wire:click="retryPublication({{ $item->id }})" class="font-semibold text-danger-600 hover:underline">
                                                    Retry
                                                </button>
                                            @endif
                                            @if ($firstLink)
                                                <a href="{{ $firstLink }}" target="_blank" rel="noreferrer" class="font-semibold text-success-600 hover:underline">
                                                    Buka ↗
                                                </a>
                                            @endif
                                        </div>

                                        {{-- Mobile & Keyboard Reorder Controls --}}
                                        <div class="flex items-center gap-1">
                                            <button type="button" wire:click="moveCardOrder({{ $item->id }}, -1)" title="Geser naik" class="rounded border border-gray-200 px-1.5 py-0.5 text-[10px] font-bold text-gray-500 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                                                ↑
                                            </button>
                                            <button type="button" wire:click="moveCardOrder({{ $item->id }}, 1)" title="Geser turun" class="rounded border border-gray-200 px-1.5 py-0.5 text-[10px] font-bold text-gray-500 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                                                ↓
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-xs text-gray-400 dark:border-gray-700">
                                    Belum ada konten di {{ $colMeta['label'] }}.
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            {{-- CALENDAR VIEW --}}
            @php
                $calendar = $this->calendarData;
            @endphp
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <x-filament::button type="button" size="sm" color="gray" wire:click="previousCalendarPeriod">‹</x-filament::button>
                        <x-filament::button type="button" size="sm" color="gray" wire:click="todayCalendarPeriod">Hari Ini</x-filament::button>
                        <x-filament::button type="button" size="sm" color="gray" wire:click="nextCalendarPeriod">›</x-filament::button>
                        <h3 class="ml-2 text-base font-bold text-gray-900 dark:text-white">{{ $calendar['label'] }}</h3>
                    </div>

                    <div class="flex items-center gap-2">
                        <x-filament::button type="button" size="sm" :color="$calendarMode === 'month' ? 'primary' : 'gray'" wire:click="$set('calendarMode', 'month')">
                            Bulanan
                        </x-filament::button>
                        <x-filament::button type="button" size="sm" :color="$calendarMode === 'week' ? 'primary' : 'gray'" wire:click="$set('calendarMode', 'week')">
                            Mingguan
                        </x-filament::button>
                    </div>
                </div>

                <div class="grid grid-cols-7 gap-2 text-center text-xs font-bold text-gray-500">
                    <div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div>Sab</div><div>Min</div>
                </div>

                <div class="mt-2 grid grid-cols-7 gap-2">
                    @foreach ($calendar['days'] as $day)
                        <div
                            x-on:dragover.prevent="dragOverDate = '{{ $day['date'] }}'"
                            x-on:dragleave="if (dragOverDate === '{{ $day['date'] }}') dragOverDate = null"
                            x-on:drop.prevent="
                                dragOverDate = null;
                                if (draggingId) { $wire.rescheduleToDate(draggingId, '{{ $day['date'] }}'); draggingId = null; }
                            "
                            :class="dragOverDate === '{{ $day['date'] }}' ? 'ring-2 ring-primary-500 bg-primary-50' : ''"
                            class="min-h-[110px] rounded-lg border border-gray-200 p-2 {{ $day['isCurrentMonth'] ? 'bg-white dark:bg-gray-800' : 'bg-gray-50 opacity-60 dark:bg-gray-900' }}"
                        >
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="font-bold {{ $day['isToday'] ? 'rounded-full bg-primary-600 px-2 py-0.5 text-white' : 'text-gray-700 dark:text-gray-300' }}">
                                    {{ $day['day'] }}
                                </span>
                            </div>

                            <div class="space-y-1">
                                @foreach ($day['items'] as $cItem)
                                    <div
                                        draggable="true"
                                        x-on:dragstart="draggingId = {{ $cItem->id }}"
                                        wire:click="openDetailDrawer({{ $cItem->id }})"
                                        class="cursor-pointer truncate rounded px-1.5 py-1 text-[11px] font-semibold {{ $cItem->status->value === 'published' ? 'bg-success-100 text-success-800' : 'bg-info-100 text-info-800' }}"
                                        title="{{ $cItem->title }}"
                                    >
                                        {{ ($cItem->scheduled_at ?? $cItem->published_at)?->format('H:i') }} {{ $cItem->title }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- CREATE / EDIT MODAL --}}
        @if ($showFormModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
                    <div class="mb-4 flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-700">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                            {{ $editingId ? 'Edit Konten Marketing' : 'Buat Konten Marketing' }}
                        </h3>
                        <button type="button" wire:click="$set('showFormModal', false)" class="text-sm font-bold text-gray-500">✕</button>
                    </div>

                    <div class="space-y-4 text-sm">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold">Judul / Topik Konten *</label>
                                <input type="text" wire:model="formTitle" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-xs dark:border-gray-700 dark:bg-gray-800" />
                                @error('formTitle') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold">Kategori Konten</label>
                                <input type="text" wire:model="formCategory" placeholder="mis. Edukasi, Promo, Review Unit" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-xs dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold">Status Workflow</label>
                                <select wire:model.live="formStatus" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-xs dark:border-gray-700 dark:bg-gray-800">
                                    <option value="idea">Ide</option>
                                    <option value="draft">Draft</option>
                                    <option value="scheduled">Schedule</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold">Target Tanggal (Opsional)</label>
                                <input type="date" wire:model="formTargetDate" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-xs dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold">Deskripsi Ide / Catatan</label>
                            <textarea wire:model="formIdeaDescription" rows="2" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-xs dark:border-gray-700 dark:bg-gray-800"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold">Caption Global (Default)</label>
                            <textarea wire:model.live.debounce.300ms="formCaption" rows="3" placeholder="Tulis caption default untuk semua platform..." class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-xs dark:border-gray-700 dark:bg-gray-800"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold">Hashtag Global (Default)</label>
                            <input type="text" wire:model.live.debounce.300ms="formHashtags" placeholder="#andixilaptop #laptopbekas #servicelaptop" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-xs dark:border-gray-700 dark:bg-gray-800" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold">Upload Media (Gambar / Video, maks. 50MB)</label>
                            <input type="file" multiple wire:model="formUploads" accept="image/*,video/*" class="mt-1 w-full text-xs" />

                            @if ($this->editingMedia->isNotEmpty())
                                <div class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-4">
                                    @foreach ($this->editingMedia as $m)
                                        <div class="relative rounded-lg border border-gray-200 p-1">
                                            @if ($m->media_type === 'video')
                                                <div class="flex h-20 items-center justify-center bg-gray-900 p-1 text-center text-[10px] text-white">{{ $m->original_name }}</div>
                                            @else
                                                <img src="{{ $m->url() }}" alt="{{ $m->original_name }}" class="h-20 w-full rounded object-cover" />
                                            @endif
                                            <button type="button" wire:click="deleteExistingMedia({{ $m->id }})" class="mt-1 w-full rounded bg-danger-50 py-0.5 text-[10px] font-semibold text-danger-700">
                                                Hapus
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div>
                            <label class="block text-xs font-semibold">Pilih Akun Platform Tujuan (Multi-Platform)</label>
                            @if ($this->socialAccounts->isEmpty())
                                <p class="mt-1 text-xs text-warning-600">
                                    Belum ada akun tersinkron. Buka <a href="{{ \App\Filament\Pages\TebarSettings::getUrl() }}" class="underline">Integrasi Tebar</a> untuk sinkronisasi akun.
                                </p>
                            @else
                                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    @foreach ($this->socialAccounts as $acc)
                                        <label class="flex items-center gap-2 rounded-lg border border-gray-200 p-2 text-xs dark:border-gray-700">
                                            <input type="checkbox" value="{{ $acc->id }}" wire:model.live="formAccountIds" />
                                            <span class="font-semibold">{{ $acc->label() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Per-Platform Customization & Preview --}}
                        @if (count($formAccountIds) > 0)
                            @php
                                $selectedAccounts = $this->socialAccounts->whereIn('id', $formAccountIds);
                                $currentTabId = $activePlatformTab ?? $selectedAccounts->first()?->id;
                                $currentAcc = $selectedAccounts->firstWhere('id', $currentTabId) ?? $selectedAccounts->first();
                            @endphp
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/60">
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-gray-800 dark:text-white">
                                        Kustomisasi &amp; Preview per Platform
                                    </span>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($selectedAccounts as $acc)
                                            <button
                                                type="button"
                                                wire:click="$set('activePlatformTab', {{ $acc->id }})"
                                                class="rounded-full px-3 py-1 text-[11px] font-bold transition {{ $currentAcc?->id === $acc->id ? 'bg-primary-600 text-white' : 'bg-white text-gray-700 border border-gray-200' }}"
                                            >
                                                {{ $acc->label() }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                @if ($currentAcc)
                                    @php
                                        $accId = $currentAcc->id;
                                        $customCap = trim((string) ($formPlatformConfigs[$accId]['custom_caption'] ?? ''));
                                        $customHash = trim((string) ($formPlatformConfigs[$accId]['custom_hashtags'] ?? ''));
                                        $previewText = trim(($customCap !== '' ? $customCap : $formCaption)."\n\n".($customHash !== '' ? $customHash : $formHashtags));
                                    @endphp
                                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                        <div class="space-y-3">
                                            <div>
                                                <label class="block text-[11px] font-semibold">Caption Khusus {{ ucfirst($currentAcc->platform) }} (Opsional)</label>
                                                <textarea
                                                    wire:model.live.debounce.300ms="formPlatformConfigs.{{ $accId }}.custom_caption"
                                                    rows="3"
                                                    placeholder="Kosongkan untuk menggunakan Caption Global..."
                                                    class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs dark:border-gray-700 dark:bg-gray-900"
                                                ></textarea>
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold">Hashtag Khusus {{ ucfirst($currentAcc->platform) }} (Opsional)</label>
                                                <input
                                                    type="text"
                                                    wire:model.live.debounce.300ms="formPlatformConfigs.{{ $accId }}.custom_hashtags"
                                                    placeholder="Kosongkan untuk menggunakan Hashtag Global..."
                                                    class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs dark:border-gray-700 dark:bg-gray-900"
                                                />
                                            </div>

                                            @if ($this->editingMedia->isNotEmpty())
                                                <div>
                                                    <label class="block text-[11px] font-semibold">Pilih Media Khusus (Opsional, kosong = semua)</label>
                                                    <div class="mt-1 space-y-1">
                                                        @foreach ($this->editingMedia as $m)
                                                            <label class="flex items-center gap-2 text-[11px]">
                                                                <input type="checkbox" value="{{ $m->id }}" wire:model.live="formPlatformConfigs.{{ $accId }}.media_ids" />
                                                                <span class="truncate">{{ $m->original_name }} ({{ $m->media_type }})</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
                                            <div class="mb-1 flex items-center justify-between text-[11px]">
                                                <span class="font-bold text-primary-600 uppercase">Preview {{ $currentAcc->platform }}</span>
                                                <span class="text-gray-400">{{ mb_strlen($previewText) }} karakter</span>
                                            </div>
                                            <p class="whitespace-pre-line text-xs text-gray-700 dark:text-gray-300">{{ $previewText !== '' ? $previewText : '(Belum ada caption)' }}</p>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold">Tanggal Publikasi (Schedule)</label>
                                <input type="date" wire:model="formScheduledDate" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-xs dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold">Jam Publikasi</label>
                                <input type="time" wire:model="formScheduledTime" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-xs dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                        <x-filament::button type="button" color="gray" wire:click="$set('showFormModal', false)">
                            Batal
                        </x-filament::button>
                        <x-filament::button type="button" color="gray" wire:click="saveContent('save')" wire:loading.attr="disabled">
                            Simpan
                        </x-filament::button>
                        <x-filament::button type="button" color="info" wire:click="saveContent('schedule')" wire:loading.attr="disabled">
                            Jadwalkan via Tebar
                        </x-filament::button>
                        <x-filament::button type="button" color="success" wire:click="saveContent('publish')" wire:loading.attr="disabled">
                            Publikasikan Sekarang
                        </x-filament::button>
                    </div>
                </div>
            </div>
        @endif

        {{-- DETAIL DRAWER --}}
        @if ($showDetailDrawer && ($detail = $this->detailContent))
            <div class="fixed inset-0 z-50 flex justify-end bg-black/50">
                <div class="h-full w-full max-w-xl overflow-y-auto bg-white p-6 shadow-2xl dark:bg-gray-900">
                    <div class="flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700">
                        <div>
                            <div class="flex flex-wrap gap-2">
                                <span class="rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-bold text-primary-700">
                                    Workflow: {{ $detail->status->getLabel() }}
                                </span>
                                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-700">
                                    Publikasi: {{ $detail->publication_status->getLabel() }}
                                </span>
                            </div>
                            <h3 class="mt-2 text-lg font-bold text-gray-900 dark:text-white">{{ $detail->title }}</h3>
                            @if ($detail->scheduled_at)
                                <p class="mt-1 text-xs text-info-600">Jadwal: {{ $detail->scheduled_at->format('d M Y H:i') }}</p>
                            @endif
                        </div>
                        <button type="button" wire:click="closeDetailDrawer" class="text-sm font-bold text-gray-500">✕</button>
                    </div>

                    <div class="mt-4 space-y-5 text-xs">
                        @if ($detail->idea_description)
                            <div>
                                <div class="font-bold text-gray-700 dark:text-gray-300">Deskripsi Ide</div>
                                <p class="mt-1 whitespace-pre-line text-gray-600 dark:text-gray-400">{{ $detail->idea_description }}</p>
                            </div>
                        @endif

                        <div>
                            <div class="font-bold text-gray-700 dark:text-gray-300">Caption Global &amp; Hashtag</div>
                            <div class="mt-1 rounded-lg bg-gray-50 p-3 whitespace-pre-line text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                {{ $detail->fullCaption() ?: '-' }}
                            </div>
                        </div>

                        @if ($detail->platforms->isNotEmpty())
                            <div>
                                <div class="mb-2 font-bold text-gray-700 dark:text-gray-300">Konfigurasi per Platform</div>
                                <div class="space-y-2">
                                    @foreach ($detail->platforms as $plat)
                                        <div class="rounded-lg border border-gray-200 p-2.5 dark:border-gray-700">
                                            <div class="font-bold text-primary-700">{{ $plat->socialAccount?->label() ?? ucfirst($plat->platform) }}</div>
                                            <p class="mt-1 whitespace-pre-line text-gray-600 dark:text-gray-400">
                                                {{ $plat->effectiveCaption($detail) ?: '(Menggunakan media)' }}
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($detail->media->isNotEmpty())
                            <div>
                                <div class="mb-2 font-bold text-gray-700 dark:text-gray-300">Media ({{ $detail->media->count() }})</div>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ($detail->media as $m)
                                        @if ($m->media_type === 'video')
                                            <video controls src="{{ $m->url() }}" class="h-32 w-full rounded-lg bg-black object-cover"></video>
                                        @else
                                            <img src="{{ $m->url() }}" alt="{{ $m->original_name }}" class="h-32 w-full rounded-lg object-cover" />
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div>
                            <div class="mb-2 flex items-center justify-between">
                                <span class="font-bold text-gray-700 dark:text-gray-300">Publication Tracking</span>
                                @if ($detail->tebar_post_id)
                                    <button type="button" wire:click="syncStatus({{ $detail->id }})" class="font-semibold text-primary-600 hover:underline">
                                        ↻ Refresh Status
                                    </button>
                                @endif
                            </div>
                            @if ($detail->publications->isEmpty())
                                <p class="text-gray-500">Belum dikirim ke API Tebar.</p>
                            @else
                                <div class="space-y-2">
                                    @foreach ($detail->publications as $pub)
                                        @php
                                            $pStatus = $pub->status->value;
                                            $pIcon = match ($pStatus) {
                                                'success' => '✓',
                                                'failed' => '✕',
                                                'submitted' => '↗',
                                                'processing' => '⟳',
                                                'cancelled' => '⊘',
                                                default => '•',
                                            };
                                        @endphp
                                        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                            <div class="flex items-center justify-between">
                                                <span class="font-bold text-gray-900 dark:text-white">
                                                    {{ strtoupper($pub->platform) }} · {{ $pub->socialAccount?->display_name ?? $pub->socialAccount?->username ?? '-' }}
                                                </span>
                                                <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $pStatus === 'success' ? 'bg-success-100 text-success-800' : ($pStatus === 'failed' ? 'bg-danger-100 text-danger-800' : 'bg-info-100 text-info-800') }}">
                                                    <span>{{ $pIcon }}</span>
                                                    <span>{{ $pub->status->getLabel() }}</span>
                                                </span>
                                            </div>
                                            <div class="mt-1.5 space-y-0.5 text-[11px] text-gray-500">
                                                @if ($pub->submitted_at)
                                                    <div>Dikirim: {{ $pub->submitted_at->format('d M Y H:i') }} (Percobaan: {{ $pub->attempt_count }})</div>
                                                @endif
                                                @if ($pub->published_at)
                                                    <div>Dipublikasikan: {{ $pub->published_at->format('d M Y H:i') }}</div>
                                                @endif
                                                @if ($pub->platform_post_id || $pub->tebar_post_id)
                                                    <div>ID Eksternal: <code class="text-[10px]">{{ $pub->platform_post_id ?: $pub->tebar_post_id }}</code></div>
                                                @endif
                                            </div>
                                            @if ($pub->permalink)
                                                <a href="{{ $pub->permalink }}" target="_blank" rel="noreferrer" class="mt-1.5 inline-block font-semibold text-primary-600 hover:underline">
                                                    Buka Postingan ↗
                                                </a>
                                            @endif
                                            @if ($pub->error_message)
                                                <div class="mt-1.5 rounded bg-danger-50 p-2 text-danger-700">
                                                    Error: {{ $pub->error_message }}
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div>
                            <div class="mb-2 font-bold text-gray-700 dark:text-gray-300">Riwayat Aktivitas</div>
                            <div class="space-y-2 border-l-2 border-gray-200 pl-3 dark:border-gray-700">
                                @foreach ($detail->activityLogs as $log)
                                    <div>
                                        <div class="font-semibold text-gray-800 dark:text-gray-200">{{ $log->description }}</div>
                                        @if ($log->old_value || $log->new_value)
                                            <div class="text-[10px] text-gray-500">{{ $log->old_value ?: '-' }} → {{ $log->new_value ?: '-' }}</div>
                                        @endif
                                        <div class="text-[11px] text-gray-400">
                                            {{ $log->actor?->name ?? 'Sistem' }} · {{ $log->created_at?->format('d M Y H:i') }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                            <x-filament::button type="button" size="sm" color="primary" wire:click="openEditModal({{ $detail->id }})">
                                Edit
                            </x-filament::button>
                            <x-filament::button type="button" size="sm" color="gray" wire:click="duplicateContent({{ $detail->id }})">
                                Duplikasi
                            </x-filament::button>
                            @if ($detail->tebar_post_id)
                                <x-filament::button type="button" size="sm" color="info" wire:click="syncStatus({{ $detail->id }})">
                                    Refresh Status
                                </x-filament::button>
                            @endif
                            @if ($detail->status->value === 'scheduled')
                                <x-filament::button type="button" size="sm" color="warning" wire:click="cancelSchedule({{ $detail->id }})">
                                    Batalkan Jadwal
                                </x-filament::button>
                            @endif
                            @if ($detail->publication_status->value === 'failed')
                                <x-filament::button type="button" size="sm" color="danger" wire:click="retryPublication({{ $detail->id }})">
                                    Retry Publikasi
                                </x-filament::button>
                            @endif
                            <x-filament::button type="button" size="sm" color="danger" wire:click="deleteContent({{ $detail->id }})" wire:confirm="Hapus konten ini?">
                                Hapus
                            </x-filament::button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
