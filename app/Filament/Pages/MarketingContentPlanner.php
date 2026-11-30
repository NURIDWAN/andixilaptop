<?php

namespace App\Filament\Pages;

use App\Enums\MarketingContentStatus;
use App\Enums\UserRole;
use App\Models\MarketingContent;
use App\Models\MarketingContentMedia;
use App\Models\SocialAccount;
use App\Services\Marketing\MarketingContentService;
use App\Services\Marketing\MarketingPublicationService;
use BackedEnum;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;
use UnitEnum;

class MarketingContentPlanner extends Page
{
    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Kanban & Planner Konten';

    protected static ?string $title = 'Marketing Content Planner';

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.marketing-content-planner';

    public string $viewMode = 'kanban';

    public string $calendarMode = 'month';

    public string $calendarDate = '';

    // Filters
    public string $search = '';

    public string $platformFilter = '';

    public string $categoryFilter = '';

    public string $statusFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    // Create / Edit Modal
    public bool $showFormModal = false;

    public ?int $editingId = null;

    public string $formTitle = '';

    public string $formCategory = '';

    public string $formStatus = 'idea';

    public string $formIdeaDescription = '';

    public string $formCaption = '';

    public string $formHashtags = '';

    public string $formTargetDate = '';

    public string $formScheduledDate = '';

    public string $formScheduledTime = '09:00';

    /** @var list<int> */
    public array $formAccountIds = [];

    /** @var array<int|string, array{custom_caption: string, custom_hashtags: string, media_ids: list<int>}> */
    public array $formPlatformConfigs = [];

    public ?int $activePlatformTab = null;

    /** @var list<TemporaryUploadedFile> */
    public array $formUploads = [];

    // Detail Drawer
    public bool $showDetailDrawer = false;

    public ?int $detailContentId = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            UserRole::Owner->value,
            UserRole::Admin->value,
            UserRole::ContentStaff->value,
        ]);
    }

    public function mount(): void
    {
        $this->calendarDate = now()->format('Y-m-d');
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->platformFilter = '';
        $this->categoryFilter = '';
        $this->statusFilter = '';
        $this->dateFrom = '';
        $this->dateTo = '';
    }

    public function openCreateModal(string $status = 'idea'): void
    {
        $this->resetForm();
        $this->formStatus = in_array($status, ['idea', 'draft', 'scheduled', 'published'], true)
            ? $status
            : 'idea';

        if ($this->formStatus === 'scheduled') {
            $this->formScheduledDate = now()->addDay()->format('Y-m-d');
            $this->formScheduledTime = '09:00';
        }

        $this->showFormModal = true;
    }

    public function openEditModal(int $contentId): void
    {
        $content = MarketingContent::query()
            ->with(['platforms', 'media'])
            ->findOrFail($contentId);

        $this->resetForm();
        $this->editingId = $content->id;
        $this->formTitle = $content->title;
        $this->formCategory = (string) ($content->category ?? '');
        $this->formStatus = $content->status->value;
        $this->formIdeaDescription = (string) ($content->idea_description ?? '');
        $this->formCaption = (string) ($content->caption ?? '');
        $this->formHashtags = (string) ($content->hashtags ?? '');
        $this->formTargetDate = $content->target_date?->format('Y-m-d') ?? '';
        $this->formScheduledDate = $content->scheduled_at?->format('Y-m-d') ?? '';
        $this->formScheduledTime = $content->scheduled_at?->format('H:i') ?? '09:00';
        $this->formAccountIds = $content->platforms->pluck('social_account_id')->map(fn ($id) => (int) $id)->all();
        $this->formPlatformConfigs = [];
        foreach ($content->platforms as $p) {
            $this->formPlatformConfigs[$p->social_account_id] = [
                'custom_caption' => (string) ($p->custom_caption ?? ''),
                'custom_hashtags' => (string) ($p->custom_hashtags ?? ''),
                'media_ids' => is_array($p->media_ids) ? array_map('intval', $p->media_ids) : [],
            ];
        }
        $this->activePlatformTab = $this->formAccountIds[0] ?? null;

        $this->showDetailDrawer = false;
        $this->showFormModal = true;
    }

    public function updatedFormAccountIds(): void
    {
        $ids = array_values(array_unique(array_map('intval', $this->formAccountIds)));
        $this->formAccountIds = $ids;

        foreach ($ids as $id) {
            if (! isset($this->formPlatformConfigs[$id])) {
                $this->formPlatformConfigs[$id] = [
                    'custom_caption' => '',
                    'custom_hashtags' => '',
                    'media_ids' => [],
                ];
            }
        }

        if ($this->activePlatformTab === null || ! in_array($this->activePlatformTab, $ids, true)) {
            $this->activePlatformTab = $ids[0] ?? null;
        }
    }

    public function saveContent(
        string $actionMode,
        MarketingContentService $contentService,
        MarketingPublicationService $publicationService,
    ): void {
        $this->validate([
            'formTitle' => ['required', 'string', 'max:200'],
            'formCategory' => ['nullable', 'string', 'max:80'],
            'formStatus' => ['required', 'in:idea,draft,scheduled,published'],
            'formIdeaDescription' => ['nullable', 'string', 'max:5000'],
            'formCaption' => ['nullable', 'string', 'max:5000'],
            'formHashtags' => ['nullable', 'string', 'max:1000'],
            'formTargetDate' => ['nullable', 'date'],
            'formScheduledDate' => ['nullable', 'date'],
            'formScheduledTime' => ['nullable', 'string'],
            'formAccountIds' => ['array'],
            'formUploads.*' => ['file', 'mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/quicktime', 'max:51200'],
        ], [
            'formTitle.required' => 'Judul konten wajib diisi.',
        ]);

        $scheduledAt = null;
        if ($this->formScheduledDate !== '') {
            $time = $this->formScheduledTime !== '' ? $this->formScheduledTime : '09:00';
            $scheduledAt = "{$this->formScheduledDate} {$time}:00";
        }

        $mediaFiles = [];
        foreach ($this->formUploads as $upload) {
            $path = $upload->store('marketing-media', 'public');
            $mime = (string) ($upload->getMimeType() ?? '');
            $mediaFiles[] = [
                'file_path' => $path,
                'original_name' => $upload->getClientOriginalName(),
                'mime_type' => $mime,
                'media_type' => str_starts_with($mime, 'video/') ? 'video' : 'image',
                'size_bytes' => $upload->getSize(),
            ];
        }

        $targetStatus = match ($actionMode) {
            'schedule' => MarketingContentStatus::Scheduled->value,
            'publish' => MarketingContentStatus::Published->value,
            default => $this->formStatus,
        };

        $payload = [
            'title' => $this->formTitle,
            'category' => $this->formCategory,
            'idea_description' => $this->formIdeaDescription,
            'caption' => $this->formCaption,
            'hashtags' => $this->formHashtags,
            'status' => $actionMode === 'save' ? $targetStatus : MarketingContentStatus::Draft->value,
            'target_date' => $this->formTargetDate !== '' ? $this->formTargetDate : null,
            'scheduled_at' => $scheduledAt,
            'social_account_ids' => $this->formAccountIds,
            'platform_configs' => $this->formPlatformConfigs,
            'media_files' => $mediaFiles,
        ];

        try {
            $content = $this->editingId
                ? $contentService->update(MarketingContent::query()->findOrFail($this->editingId), $payload, Auth::user())
                : $contentService->create($payload, Auth::user());

            if ($actionMode === 'schedule') {
                $publicationService->scheduleOrPublish($content, false, Auth::user());
                Notification::make()->title('Konten dijadwalkan melalui API Tebar')->success()->send();
            } elseif ($actionMode === 'publish') {
                $publicationService->scheduleOrPublish($content, true, Auth::user());
                Notification::make()->title('Konten dikirim untuk publikasi melalui API Tebar')->success()->send();
            } else {
                Notification::make()->title('Konten berhasil disimpan')->success()->send();
            }

            $this->showFormModal = false;
            $this->resetForm();
        } catch (DomainException|Throwable $e) {
            Notification::make()
                ->title('Gagal memproses konten')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function moveContent(
        int $contentId,
        string $targetStatus,
        ?int $targetPosition = null,
        ?MarketingContentService $contentService = null,
        ?MarketingPublicationService $publicationService = null,
    ): bool {
        $contentService ??= app(MarketingContentService::class);
        $publicationService ??= app(MarketingPublicationService::class);

        $content = MarketingContent::query()->find($contentId);
        $statusEnum = MarketingContentStatus::tryFrom($targetStatus);

        if (! $content || ! $statusEnum) {
            return false;
        }

        if ($content->status === $statusEnum && $targetPosition === null) {
            return true;
        }

        try {
            if ($content->status !== $statusEnum) {
                if ($content->status === MarketingContentStatus::Published) {
                    throw new DomainException('Konten yang sudah Published tidak dapat dipindahkan kembali secara manual. Gunakan fitur Duplikasi.');
                }

                if ($statusEnum === MarketingContentStatus::Published) {
                    throw new DomainException('Status Published hanya dapat diberikan setelah konfirmasi publikasi dari Tebar.');
                }

                if ($content->status === MarketingContentStatus::Scheduled && in_array($statusEnum, [MarketingContentStatus::Draft, MarketingContentStatus::Idea], true)) {
                    $publicationService->cancelSchedule($content, Auth::user());
                    if ($statusEnum === MarketingContentStatus::Idea) {
                        $contentService->reorderAndMove($content->fresh(), $statusEnum, $targetPosition, Auth::user());
                    }
                    Notification::make()->title("Jadwal dibatalkan & dipindahkan ke {$statusEnum->getLabel()}")->success()->send();

                    return true;
                }

                if ($statusEnum === MarketingContentStatus::Scheduled) {
                    if ($content->scheduled_at === null) {
                        $this->openEditModal($content->id);
                        $this->formStatus = MarketingContentStatus::Scheduled->value;
                        $this->formScheduledDate = now()->addDay()->format('Y-m-d');
                        Notification::make()
                            ->title('Atur tanggal & jam publikasi terlebih dahulu')
                            ->warning()
                            ->send();

                        return false;
                    }

                    $contentService->reorderAndMove($content, $statusEnum, $targetPosition, Auth::user());
                    $publicationService->scheduleOrPublish($content->fresh(), false, Auth::user());
                    Notification::make()->title('Konten dijadwalkan di Tebar')->success()->send();

                    return true;
                }
            }

            $contentService->reorderAndMove($content, $statusEnum, $targetPosition, Auth::user());
            Notification::make()->title("Urutan / status {$statusEnum->getLabel()} diperbarui")->success()->send();

            return true;
        } catch (DomainException|Throwable $e) {
            Notification::make()
                ->title('Gagal memindahkan konten')
                ->body($e->getMessage())
                ->danger()
                ->send();

            return false;
        }
    }

    public function moveCardOrder(int $contentId, int $delta, MarketingContentService $contentService): void
    {
        $content = MarketingContent::query()->find($contentId);
        if (! $content) {
            return;
        }

        $siblings = MarketingContent::query()
            ->where('status', $content->status->value)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->values();

        $currentIndex = $siblings->search($content->id);
        if ($currentIndex === false) {
            return;
        }

        $newIndex = max(0, min($siblings->count() - 1, (int) $currentIndex + $delta));
        if ($newIndex === $currentIndex) {
            return;
        }

        $contentService->reorderAndMove($content, $content->status, $newIndex, Auth::user());
    }

    public function rescheduleToDate(
        int $contentId,
        string $dateStr,
        MarketingContentService $contentService,
        MarketingPublicationService $publicationService,
    ): void {
        $content = MarketingContent::query()->find($contentId);
        if (! $content) {
            return;
        }

        try {
            $time = $content->scheduled_at?->format('H:i:s') ?? '09:00:00';
            $newSchedule = Carbon::parse("{$dateStr} {$time}");

            $contentService->update($content, [
                'scheduled_at' => $newSchedule->toIso8601String(),
            ], Auth::user());

            if ($content->status === MarketingContentStatus::Scheduled && filled($content->tebar_post_id)) {
                $publicationService->scheduleOrPublish($content->fresh(), false, Auth::user());
            }

            Notification::make()
                ->title('Jadwal diperbarui ke '.$newSchedule->format('d M Y H:i'))
                ->success()
                ->send();
        } catch (DomainException|Throwable $e) {
            Notification::make()->title('Gagal mengubah jadwal')->body($e->getMessage())->danger()->send();
        }
    }

    public function openDetailDrawer(int $contentId): void
    {
        $this->detailContentId = $contentId;
        $this->showDetailDrawer = true;
    }

    public function closeDetailDrawer(): void
    {
        $this->showDetailDrawer = false;
        $this->detailContentId = null;
    }

    public function duplicateContent(int $contentId, MarketingContentService $contentService): void
    {
        $content = MarketingContent::query()->findOrFail($contentId);
        $copy = $contentService->duplicate($content, Auth::user());
        Notification::make()->title("Konten diduplikasi: {$copy->title}")->success()->send();
    }

    public function convertIdeaToDraft(int $contentId, MarketingContentService $contentService): void
    {
        $content = MarketingContent::query()->findOrFail($contentId);
        $contentService->moveToStatus($content, MarketingContentStatus::Draft, Auth::user());
        Notification::make()->title('Ide diubah menjadi Draft')->success()->send();
    }

    public function cancelSchedule(int $contentId, MarketingPublicationService $publicationService): void
    {
        try {
            $content = MarketingContent::query()->findOrFail($contentId);
            $publicationService->cancelSchedule($content, Auth::user());
            Notification::make()->title('Jadwal dibatalkan')->warning()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal membatalkan jadwal')->body($e->getMessage())->danger()->send();
        }
    }

    public function retryPublication(int $contentId, MarketingPublicationService $publicationService): void
    {
        try {
            $content = MarketingContent::query()->findOrFail($contentId);
            $publicationService->retryFailed($content, Auth::user());
            Notification::make()->title('Publikasi ulang dikirim ke Tebar')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal memproses ulang')->body($e->getMessage())->danger()->send();
        }
    }

    public function syncStatus(int $contentId, MarketingPublicationService $publicationService): void
    {
        try {
            $content = MarketingContent::query()->findOrFail($contentId);
            $publicationService->syncPostStatus($content);
            Notification::make()->title('Status disinkronkan dari Tebar')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal sinkronisasi status')->body($e->getMessage())->danger()->send();
        }
    }

    public function deleteContent(int $contentId, MarketingContentService $contentService): void
    {
        $content = MarketingContent::query()->findOrFail($contentId);
        $contentService->logActivity($content, 'deleted', 'Konten dihapus', actor: Auth::user());
        $content->delete();

        $this->closeDetailDrawer();
        Notification::make()->title('Konten dihapus')->success()->send();
    }

    public function deleteExistingMedia(int $mediaId, MarketingContentService $contentService): void
    {
        $media = MarketingContentMedia::query()->find($mediaId);
        if ($media) {
            $contentService->removeMedia($media, Auth::user());
            Notification::make()->title('Media dihapus')->success()->send();
        }
    }

    public function previousCalendarPeriod(): void
    {
        $date = Carbon::parse($this->calendarDate ?: now()->format('Y-m-d'));
        $this->calendarDate = ($this->calendarMode === 'week' ? $date->subWeek() : $date->subMonth())->format('Y-m-d');
    }

    public function nextCalendarPeriod(): void
    {
        $date = Carbon::parse($this->calendarDate ?: now()->format('Y-m-d'));
        $this->calendarDate = ($this->calendarMode === 'week' ? $date->addWeek() : $date->addMonth())->format('Y-m-d');
    }

    public function todayCalendarPeriod(): void
    {
        $this->calendarDate = now()->format('Y-m-d');
    }

    /**
     * @return array<string, int>
     */
    public function getSummaryCountsProperty(): array
    {
        $counts = MarketingContent::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $idea = (int) ($counts[MarketingContentStatus::Idea->value] ?? 0);
        $draft = (int) ($counts[MarketingContentStatus::Draft->value] ?? 0);
        $scheduled = (int) ($counts[MarketingContentStatus::Scheduled->value] ?? 0);
        $published = (int) ($counts[MarketingContentStatus::Published->value] ?? 0);

        return [
            'total' => $idea + $draft + $scheduled + $published,
            'idea' => $idea,
            'draft' => $draft,
            'scheduled' => $scheduled,
            'published' => $published,
        ];
    }

    /**
     * @return Collection<int, MarketingContent>
     */
    public function getFilteredContentsProperty(): Collection
    {
        return MarketingContent::query()
            ->with(['media', 'platforms.socialAccount', 'publications', 'author'])
            ->when($this->search !== '', function (Builder $q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('title', 'like', $term)
                        ->orWhere('caption', 'like', $term)
                        ->orWhere('category', 'like', $term);
                });
            })
            ->when($this->platformFilter !== '', function (Builder $q): void {
                $q->whereHas('platforms', fn (Builder $p) => $p->where('platform', $this->platformFilter));
            })
            ->when($this->categoryFilter !== '', fn (Builder $q) => $q->where('category', $this->categoryFilter))
            ->when($this->statusFilter !== '', fn (Builder $q) => $q->where('status', $this->statusFilter))
            ->when($this->dateFrom !== '', function (Builder $q): void {
                $from = Carbon::parse($this->dateFrom)->startOfDay();
                $q->where(function (Builder $sub) use ($from): void {
                    $sub->where('scheduled_at', '>=', $from)
                        ->orWhere('published_at', '>=', $from)
                        ->orWhere('target_date', '>=', $from);
                });
            })
            ->when($this->dateTo !== '', function (Builder $q): void {
                $to = Carbon::parse($this->dateTo)->endOfDay();
                $q->where(function (Builder $sub) use ($to): void {
                    $sub->where('scheduled_at', '<=', $to)
                        ->orWhere('published_at', '<=', $to)
                        ->orWhere('target_date', '<=', $to);
                });
            })
            ->orderBy('sort_order')
            ->latest('id')
            ->get();
    }

    /**
     * @return Collection<int, SocialAccount>
     */
    public function getSocialAccountsProperty(): Collection
    {
        return SocialAccount::query()
            ->orderBy('platform')
            ->orderBy('display_name')
            ->get();
    }

    /**
     * @return list<string>
     */
    public function getAvailableCategoriesProperty(): array
    {
        return MarketingContent::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->all();
    }

    /**
     * @return list<string>
     */
    public function getAvailablePlatformsProperty(): array
    {
        $fromAccounts = SocialAccount::query()->distinct()->pluck('platform')->all();

        return array_values(array_unique(array_merge(
            ['instagram', 'facebook', 'tiktok', 'youtube', 'linkedin', 'x'],
            $fromAccounts,
        )));
    }

    public function getDetailContentProperty(): ?MarketingContent
    {
        if (! $this->detailContentId) {
            return null;
        }

        return MarketingContent::query()
            ->with(['media', 'platforms.socialAccount', 'publications.socialAccount', 'activityLogs.actor', 'author'])
            ->find($this->detailContentId);
    }

    public function getEditingMediaProperty(): Collection
    {
        if (! $this->editingId) {
            return collect();
        }

        return MarketingContentMedia::query()
            ->where('marketing_content_id', $this->editingId)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @return array{label: string, days: list<array{date: string, day: int, isCurrentMonth: bool, isToday: bool, items: Collection<int, MarketingContent>}>}
     */
    public function getCalendarDataProperty(): array
    {
        $anchor = Carbon::parse($this->calendarDate ?: now()->format('Y-m-d'));

        if ($this->calendarMode === 'week') {
            $start = $anchor->copy()->startOfWeek(CarbonInterface::MONDAY);
            $end = $anchor->copy()->endOfWeek(CarbonInterface::SUNDAY);
            $label = $start->translatedFormat('d M').' – '.$end->translatedFormat('d M Y');
        } else {
            $start = $anchor->copy()->startOfMonth()->startOfWeek(CarbonInterface::MONDAY);
            $end = $anchor->copy()->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);
            $label = $anchor->translatedFormat('F Y');
        }

        $items = $this->filteredContents;
        $days = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $dateStr = $cursor->format('Y-m-d');
            $dayItems = $items->filter(function (MarketingContent $item) use ($dateStr): bool {
                $itemDate = $item->scheduled_at ?? $item->published_at ?? $item->target_date;

                return $itemDate?->format('Y-m-d') === $dateStr;
            })->values();

            $days[] = [
                'date' => $dateStr,
                'day' => $cursor->day,
                'isCurrentMonth' => $cursor->month === $anchor->month,
                'isToday' => $cursor->isToday(),
                'items' => $dayItems,
            ];

            $cursor->addDay();
        }

        return [
            'label' => $label,
            'days' => $days,
        ];
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->formTitle = '';
        $this->formCategory = '';
        $this->formStatus = 'idea';
        $this->formIdeaDescription = '';
        $this->formCaption = '';
        $this->formHashtags = '';
        $this->formTargetDate = '';
        $this->formScheduledDate = '';
        $this->formScheduledTime = '09:00';
        $this->formAccountIds = [];
        $this->formPlatformConfigs = [];
        $this->activePlatformTab = null;
        $this->formUploads = [];
    }
}
