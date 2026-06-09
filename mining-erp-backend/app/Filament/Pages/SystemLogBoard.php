<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\File;
use UnitEnum;

class SystemLogBoard extends Page
{
    protected string $view = 'filament.pages.system-log-board';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedCommandLine;

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'system/logs';

    public function getLogPath(): string
    {
        return storage_path('logs/laravel.log');
    }

    public function getEntries(): array
    {
        $path = $this->getLogPath();

        if (! File::exists($path)) {
            return [];
        }

        $lines = array_filter(array_map('trim', file($path) ?: []));
        $entries = [];

        foreach (array_slice(array_reverse($lines), 0, 80) as $line) {
            if (! preg_match('/^\[(?<timestamp>[^\]]+)\]\s+\w+\.(?<level>[A-Z]+):\s+(?<rest>.+)$/', $line, $matches)) {
                continue;
            }

            $rest = $matches['rest'];
            $message = $rest;
            $context = [];

            $jsonStart = strpos($rest, '{');
            if ($jsonStart !== false) {
                $message = trim(substr($rest, 0, $jsonStart));
                $decoded = json_decode(substr($rest, $jsonStart), true);
                if (is_array($decoded)) {
                    $context = $decoded;
                }
            }

            $event = str_contains($message, ' ') ? strtok($message, ' ') : $message;
            $module = str_contains($event, '.') ? explode('.', $event, 2)[0] : 'system';

            $entries[] = [
                'timestamp' => $matches['timestamp'],
                'level' => $matches['level'],
                'event' => $event,
                'module' => $module,
                'message' => $message,
                'context' => $context,
            ];
        }

        return $entries;
    }

    public function getMetrics(): array
    {
        $entries = collect($this->getEntries());

        return [
            'parsed_entries' => $entries->count(),
            'auth_events' => $entries->filter(fn (array $entry): bool => str_starts_with($entry['event'], 'auth.'))->count(),
            'operations_events' => $entries->filter(fn (array $entry): bool => str_starts_with($entry['event'], 'operations.'))->count(),
            'critical_rows' => $entries->filter(fn (array $entry): bool => in_array($entry['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true))->count(),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('system.logs.view')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.logs.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.system');
    }

    public function getTitle(): string|Htmlable
    {
        return __('panel.logs.title');
    }
}
