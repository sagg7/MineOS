<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\OperationalEvent;
use App\Shared\Support\Web\ForgeNavigation;
use Illuminate\Contracts\View\View;

final class ConflictConsoleController extends Controller
{
    public function __invoke(): View
    {
        $entries = $this->readConflictEntries();

        return view('operations/conflicts/index', [
            'navigation' => ForgeNavigation::primary('operations.conflicts.index'),
            'logPath' => 'operational_events',
            'entries' => $entries,
            'metrics' => [
                [
                    'title' => 'Recent conflicts',
                    'value' => (string) count($entries),
                    'suffix' => 'rows',
                    'meta' => 'parsed from operations.shift_sync_conflict',
                    'tone' => empty($entries) ? 'success' : 'warning',
                    'icon' => 'sync_problem',
                ],
                [
                    'title' => 'Production',
                    'value' => (string) collect($entries)->where('operation_type', 'production')->count(),
                    'suffix' => 'conflicts',
                    'meta' => 'production retries discarded by stale revision',
                    'tone' => 'warning',
                    'icon' => 'inventory',
                ],
                [
                    'title' => 'Validation',
                    'value' => (string) collect($entries)->where('operation_type', 'validation')->count(),
                    'suffix' => 'conflicts',
                    'meta' => 'review decisions invalidated by newer server state',
                    'tone' => 'warning',
                    'icon' => 'fact_check',
                ],
                [
                    'title' => 'Affected shifts',
                    'value' => (string) collect($entries)->pluck('shift_id')->filter()->unique()->count(),
                    'suffix' => 'turnos',
                    'meta' => 'distinct shifts with revision drift',
                    'tone' => 'success',
                    'icon' => 'precision_manufacturing',
                ],
            ],
        ]);
    }

    /**
     * @return list<array{timestamp: string, operation_type: string, shift_id: int|null, shift_code: string, client_revision: string|null, current_revision: string|null, message: string}>
     */
    private function readConflictEntries(): array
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
                    'shift_code' => (string) ($context['shift_code'] ?? 'sin codigo'),
                    'client_revision' => isset($context['client_revision']) ? (string) $context['client_revision'] : null,
                    'current_revision' => isset($context['current_revision']) ? (string) $context['current_revision'] : null,
                    'message' => (string) ($context['message'] ?? $event->message ?? 'Conflicto sin detalle'),
                ];
            })
            ->all();
    }
}
