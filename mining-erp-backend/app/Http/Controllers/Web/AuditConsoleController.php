<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\OperationalEvent;
use App\Shared\Support\Web\ForgeNavigation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class AuditConsoleController extends Controller
{
    public function __invoke(Request $request): View
    {
        $entries = $this->readAuditEntries();
        $filteredEntries = $this->filterEntries($entries, [
            'module' => $request->string('module')->toString() ?: null,
            'event' => $request->string('event')->toString() ?: null,
            'user' => $request->string('user')->toString() ?: null,
            'date_from' => $request->string('date_from')->toString() ?: null,
            'date_to' => $request->string('date_to')->toString() ?: null,
        ]);

        return view('operations/audit/index', [
            'navigation' => ForgeNavigation::primary('operations.audit.index'),
            'logPath' => 'operational_events',
            'entries' => $filteredEntries,
            'filters' => [
                'module' => $request->string('module')->toString(),
                'event' => $request->string('event')->toString(),
                'user' => $request->string('user')->toString(),
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
            ],
            'modules' => collect($entries)->pluck('module')->unique()->sort()->values()->all(),
            'events' => collect($entries)->pluck('event')->unique()->sort()->values()->all(),
            'metrics' => [
                [
                    'title' => 'Filtered entries',
                    'value' => (string) count($filteredEntries),
                    'suffix' => 'rows',
                    'meta' => 'auth and operations events after current filters',
                    'tone' => empty($filteredEntries) ? 'warning' : 'success',
                    'icon' => 'manage_search',
                ],
                [
                    'title' => 'Distinct events',
                    'value' => (string) collect($filteredEntries)->pluck('event')->unique()->count(),
                    'suffix' => 'types',
                    'meta' => 'event families visible in this slice',
                    'tone' => 'success',
                    'icon' => 'tune',
                ],
                [
                    'title' => 'Actors',
                    'value' => (string) collect($filteredEntries)->pluck('actor')->filter()->unique()->count(),
                    'suffix' => 'identities',
                    'meta' => 'user ids or emails extracted from log context',
                    'tone' => 'success',
                    'icon' => 'badge',
                ],
                [
                    'title' => 'Warnings/errors',
                    'value' => (string) collect($filteredEntries)->filter(
                        fn (array $entry): bool => in_array($entry['level'], ['WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true)
                    )->count(),
                    'suffix' => 'rows',
                    'meta' => 'lines worth manual review first',
                    'tone' => 'warning',
                    'icon' => 'warning',
                ],
            ],
        ]);
    }

    /**
     * @return list<array{timestamp: string, level: string, module: string, event: string, actor: string|null, message: string, context: array<string, mixed>}>
     */
    private function readAuditEntries(): array
    {
        return OperationalEvent::query()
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
    }

    /**
     * @param  list<array{timestamp: string, level: string, module: string, event: string, actor: string|null, message: string, context: array<string, mixed>}>  $entries
     * @param  array{module: string|null, event: string|null, user: string|null, date_from: string|null, date_to: string|null}  $filters
     * @return list<array{timestamp: string, level: string, module: string, event: string, actor: string|null, message: string, context: array<string, mixed>}>
     */
    private function filterEntries(array $entries, array $filters): array
    {
        return array_values(array_filter($entries, function (array $entry) use ($filters): bool {
            if ($filters['module'] !== null && $filters['module'] !== '' && $entry['module'] !== $filters['module']) {
                return false;
            }

            if ($filters['event'] !== null && $filters['event'] !== '' && $entry['event'] !== $filters['event']) {
                return false;
            }

            if ($filters['user'] !== null && $filters['user'] !== '') {
                $needle = mb_strtolower($filters['user']);
                $contextJson = json_encode($entry['context']);
                $haystack = mb_strtolower(($entry['actor'] ?? '').' '.($contextJson ?: ''));

                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            $entryDate = substr($entry['timestamp'], 0, 10);

            if ($filters['date_from'] !== null && $filters['date_from'] !== '' && $entryDate < $filters['date_from']) {
                return false;
            }

            if ($filters['date_to'] !== null && $filters['date_to'] !== '' && $entryDate > $filters['date_to']) {
                return false;
            }

            return true;
        }));
    }
}
