<?php

namespace App\Filament\Pages;

use App\Models\OperationalEvent;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class ConflictMonitor extends Page
{
    protected string $view = 'filament.pages.conflict-monitor';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'operations/conflicts';

    public function getEntries(): array
    {
        return OperationalEvent::query()
            ->where('event', 'operations.shift_sync_conflict')
            ->latest('occurred_at')
            ->limit(200)
            ->get()
            ->map(function (OperationalEvent $event): array {
                $context = is_array($event->context) ? $event->context : [];

                return [
                    'timestamp' => $event->occurred_at?->format('Y-m-d H:i:s') ?? $event->created_at?->format('Y-m-d H:i:s') ?? '',
                    'operation_type' => (string) ($context['operation_type'] ?? 'unknown'),
                    'shift_id' => isset($context['shift_id']) ? (int) $context['shift_id'] : null,
                    'shift_code' => (string) ($context['shift_code'] ?? __('panel.conflicts.defaults.shift_code')),
                    'client_revision' => isset($context['client_revision']) ? (string) $context['client_revision'] : null,
                    'current_revision' => isset($context['current_revision']) ? (string) $context['current_revision'] : null,
                    'message' => (string) ($context['message'] ?? $event->message ?? __('panel.conflicts.defaults.message')),
                ];
            })
            ->all();
    }

    public function getMetrics(): array
    {
        $entries = collect($this->getEntries());

        return [
            'recent_conflicts' => $entries->count(),
            'production_conflicts' => $entries->where('operation_type', 'production')->count(),
            'validation_conflicts' => $entries->where('operation_type', 'validation')->count(),
            'affected_shifts' => $entries->pluck('shift_id')->filter()->unique()->count(),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('operations.conflicts.view')
            || auth()->user()?->hasPermission('shift.validation.review')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.conflicts.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public function getTitle(): string|Htmlable
    {
        return __('panel.conflicts.title');
    }
}
