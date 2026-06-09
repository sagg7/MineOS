<?php

namespace App\Filament\Pages;

use App\Models\OperationalEvent;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class AuditTrail extends Page
{
    protected string $view = 'filament.pages.audit-trail';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'system/audit';

    public ?string $module = null;

    public ?string $event = null;

    public ?string $actor = null;

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public function mount(): void
    {
        $this->module = request()->string('module')->toString() ?: null;
        $this->event = request()->string('event')->toString() ?: null;
        $this->actor = request()->string('user')->toString() ?: null;
        $this->dateFrom = request()->string('date_from')->toString() ?: null;
        $this->dateTo = request()->string('date_to')->toString() ?: null;
    }

    public function getEntries(): array
    {
        $entries = OperationalEvent::query()
            ->where(function ($query): void {
                $query
                    ->where('event', 'like', 'auth.%')
                    ->orWhere('event', 'like', 'operations.%');
            })
            ->latest('occurred_at')
            ->limit(250)
            ->get()
            ->map(fn (OperationalEvent $event): array => [
                'timestamp' => $event->occurred_at?->format('Y-m-d H:i:s') ?? $event->created_at?->format('Y-m-d H:i:s') ?? '',
                'level' => $event->level,
                'module' => $event->module,
                'event' => $event->event,
                'actor' => $event->actor,
                'message' => $event->message ?? $event->event,
                'context' => is_array($event->context) ? $event->context : [],
            ])
            ->all();

        return array_values(array_filter($entries, function (array $entry): bool {
            if ($this->module && $entry['module'] !== $this->module) {
                return false;
            }

            if ($this->event && $entry['event'] !== $this->event) {
                return false;
            }

            if ($this->actor) {
                $contextJson = json_encode($entry['context']);
                $haystack = mb_strtolower(($entry['actor'] ?? '') . ' ' . ($contextJson ?: ''));

                if (! str_contains($haystack, mb_strtolower($this->actor))) {
                    return false;
                }
            }

            $entryDate = substr($entry['timestamp'], 0, 10);

            if ($this->dateFrom && $entryDate < $this->dateFrom) {
                return false;
            }

            if ($this->dateTo && $entryDate > $this->dateTo) {
                return false;
            }

            return true;
        }));
    }

    public function getAvailableModules(): array
    {
        return OperationalEvent::query()
            ->where(function ($query): void {
                $query
                    ->where('event', 'like', 'auth.%')
                    ->orWhere('event', 'like', 'operations.%');
            })
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->filter()
            ->values()
            ->all();
    }

    public function getAvailableEvents(): array
    {
        return OperationalEvent::query()
            ->where(function ($query): void {
                $query
                    ->where('event', 'like', 'auth.%')
                    ->orWhere('event', 'like', 'operations.%');
            })
            ->distinct()
            ->orderBy('event')
            ->pluck('event')
            ->filter()
            ->values()
            ->all();
    }

    public function getMetrics(): array
    {
        $entries = collect($this->getEntries());

        return [
            'filtered_entries' => $entries->count(),
            'distinct_events' => $entries->pluck('event')->unique()->count(),
            'actors' => $entries->pluck('actor')->filter()->unique()->count(),
            'warnings' => $entries->whereIn('level', ['WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'])->count(),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('system.audit.view')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.audit.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.system');
    }

    public function getTitle(): string|Htmlable
    {
        return __('panel.audit.title');
    }
}
