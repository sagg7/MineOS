<?php

namespace App\Filament\Pages;

use App\Models\WorkflowNotification;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use UnitEnum;

class NotificationsInbox extends Page
{
    protected string $view = 'filament.pages.notifications-inbox';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedInbox;

    protected static ?int $navigationSort = 35;

    protected static ?string $slug = 'system/notifications';

    public string $severityFilter = 'all';

    public int $lastCriticalUnreadCount = 0;

    public function mount(): void
    {
        $this->lastCriticalUnreadCount = $this->getCriticalUnreadCount();
    }

    /**
     * @return Collection<int, WorkflowNotification>
     */
    public function getNotifications(): Collection
    {
        $query = WorkflowNotification::query()
            ->where('user_id', auth()->id())
            ->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
            ->orderByRaw("CASE WHEN severity = 'danger' THEN 0 WHEN severity = 'warning' THEN 1 ELSE 2 END")
            ->latest('id');

        return match ($this->severityFilter) {
            'critical' => $query->where('severity', 'danger')->whereNull('read_at')->get(),
            'info' => $query->whereIn('severity', ['info', 'warning'])->whereNull('read_at')->get(),
            'read' => $query->whereNotNull('read_at')->get(),
            default => $query->get(),
        };
    }

    public function getUnreadCount(): int
    {
        return WorkflowNotification::query()
            ->where('user_id', auth()->id())
            ->whereNull('read_at')
            ->count();
    }

    public function getCriticalUnreadCount(): int
    {
        return WorkflowNotification::query()
            ->where('user_id', auth()->id())
            ->whereNull('read_at')
            ->where('severity', 'danger')
            ->count();
    }

    public function refreshNotifications(): void
    {
        $currentCriticalUnreadCount = $this->getCriticalUnreadCount();

        if ($currentCriticalUnreadCount > $this->lastCriticalUnreadCount) {
            $this->dispatch('mineos-critical-notification');
        }

        $this->lastCriticalUnreadCount = $currentCriticalUnreadCount;
    }

    public function setSeverityFilter(string $severity): void
    {
        $this->severityFilter = in_array($severity, ['all', 'critical', 'info', 'read'], true)
            ? $severity
            : 'all';
    }

    public function markAsRead(int $notificationId): void
    {
        $notification = WorkflowNotification::query()
            ->where('user_id', auth()->id())
            ->findOrFail($notificationId);

        $notification->markAsRead();

        Notification::make()
            ->title(__('panel.notifications.messages.read'))
            ->success()
            ->send();
    }

    public function markAllAsRead(): void
    {
        WorkflowNotification::query()
            ->where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
            ]);

        $this->lastCriticalUnreadCount = 0;

        Notification::make()
            ->title(__('panel.notifications.messages.all_read'))
            ->success()
            ->send();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->check();
    }

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.notifications.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.system');
    }

    public function getTitle(): string|Htmlable
    {
        return __('panel.notifications.title');
    }

    public function badgeClassForSeverity(string $severity): string
    {
        return match ($severity) {
            'success' => 'mineos-badge mineos-badge-success',
            'warning' => 'mineos-badge mineos-badge-warning',
            'danger', 'critical' => 'mineos-badge mineos-badge-danger',
            default => 'mineos-badge mineos-badge-info',
        };
    }

    /**
     * @return array<string, string>
     */
    public function getFilterOptions(): array
    {
        return [
            'all' => __('panel.notifications.filters.all'),
            'critical' => __('panel.notifications.filters.critical'),
            'info' => __('panel.notifications.filters.info'),
            'read' => __('panel.notifications.filters.read'),
        ];
    }
}
