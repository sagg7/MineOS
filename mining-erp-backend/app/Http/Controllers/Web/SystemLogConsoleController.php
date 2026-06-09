<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Shared\Support\Web\ForgeNavigation;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\File;

final class SystemLogConsoleController extends Controller
{
    public function __invoke(): View
    {
        $path = storage_path('logs/laravel.log');
        $entries = $this->readEntries($path);

        return view('system/logs/index', [
            'navigation' => ForgeNavigation::primary('system.logs.index'),
            'logPath' => $path,
            'metrics' => [
                [
                    'title' => 'Parsed entries',
                    'value' => (string) count($entries),
                    'suffix' => 'rows',
                    'meta' => 'latest lines parsed from laravel.log',
                    'tone' => 'success',
                    'icon' => 'receipt_long',
                ],
                [
                    'title' => 'Auth events',
                    'value' => (string) collect($entries)->filter(fn (array $entry) => str_starts_with($entry['event'], 'auth.'))->count(),
                    'suffix' => 'events',
                    'meta' => 'login and logout traces',
                    'tone' => 'success',
                    'icon' => 'login',
                ],
                [
                    'title' => 'Operations events',
                    'value' => (string) collect($entries)->filter(fn (array $entry) => str_starts_with($entry['event'], 'operations.'))->count(),
                    'suffix' => 'events',
                    'meta' => 'shift, production, evidence and validation traces',
                    'tone' => 'warning',
                    'icon' => 'precision_manufacturing',
                ],
                [
                    'title' => 'Critical rows',
                    'value' => (string) collect($entries)->filter(fn (array $entry) => in_array($entry['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true))->count(),
                    'suffix' => 'alerts',
                    'meta' => 'high-severity lines visible in the current slice',
                    'tone' => 'danger',
                    'icon' => 'error',
                ],
            ],
            'entries' => $entries,
        ]);
    }

    /**
     * @return list<array{timestamp: string, level: string, event: string, module: string, message: string, context: array<string, mixed>}>
     */
    private function readEntries(string $path): array
    {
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
}
