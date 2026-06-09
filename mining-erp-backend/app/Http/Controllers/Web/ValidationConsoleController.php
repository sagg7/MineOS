<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Models\Shift;
use App\Shared\Support\Web\ForgeNavigation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class ValidationConsoleController extends Controller
{
    public function __invoke(Request $request): View
    {
        $selectedState = $request->string('state')->toString();

        $rows = Shift::query()
            ->with('validation.reviewer')
            ->withCount(['incidents', 'evidences', 'productions'])
            ->latest('id')
            ->get()
            ->map(function (Shift $shift): array {
                $state = $this->resolveState($shift->status, $shift->productions_count, $shift->incidents_count, $shift->evidences_count);

                return [
                    'id' => $shift->id,
                    'shift_code' => $shift->shift_code,
                    'front_id' => $shift->front_id,
                    'crew_name' => $shift->crew_name,
                    'supervisor_name' => $shift->supervisor_name,
                    'status' => $shift->status,
                    'incidents_count' => $shift->incidents_count,
                    'evidences_count' => $shift->evidences_count,
                    'productions_count' => $shift->productions_count,
                    'closed_at' => $shift->closed_at,
                    'validation_state' => $state,
                    'variance_note' => $this->resolveVarianceNote($shift->productions_count, $shift->incidents_count, $shift->evidences_count),
                    'review_decision' => $shift->validation?->decision ?? 'pending',
                    'review_notes' => $shift->validation?->notes,
                    'reviewed_by_name' => $shift->validation?->reviewer?->name,
                    'reviewed_at' => $shift->validation?->reviewed_at,
                ];
            });

        $allowedStates = ['all', 'ready', 'attention', 'in_progress'];
        if (! in_array($selectedState, $allowedStates, true)) {
            $selectedState = 'all';
        }

        $filteredRows = $selectedState === 'all'
            ? $rows
            : $rows->where('validation_state', $selectedState)->values();

        $frontSummary = $rows
            ->groupBy('front_id')
            ->map(fn ($group, $frontId): array => [
                'front_id' => $frontId,
                'shifts' => $group->count(),
                'ready' => $group->where('validation_state', 'ready')->count(),
                'attention' => $group->where('validation_state', 'attention')->count(),
                'production_entries' => $group->sum('productions_count'),
                'approved_reviews' => $group->where('review_decision', 'approved')->count(),
            ])
            ->sortBy('front_id')
            ->values();

        return view('operations/validation/index', [
            'navigation' => ForgeNavigation::primary('operations.validation.index'),
            'selectedState' => $selectedState,
            'filters' => [
                ['label' => 'All states', 'value' => 'all'],
                ['label' => 'Ready', 'value' => 'ready'],
                ['label' => 'Attention', 'value' => 'attention'],
                ['label' => 'In progress', 'value' => 'in_progress'],
            ],
            'metrics' => [
                [
                    'title' => 'Ready to reconcile',
                    'value' => (string) $rows->where('validation_state', 'ready')->count(),
                    'suffix' => 'shifts',
                    'meta' => 'closed and supported by production plus evidence',
                    'tone' => 'success',
                    'icon' => 'task_alt',
                ],
                [
                    'title' => 'Reviewed approved',
                    'value' => (string) $rows->where('review_decision', 'approved')->count(),
                    'suffix' => 'reviews',
                    'meta' => 'human review already closed with approval',
                    'tone' => 'success',
                    'icon' => 'verified',
                ],
                [
                    'title' => 'Need attention',
                    'value' => (string) $rows->where('validation_state', 'attention')->count(),
                    'suffix' => 'alerts',
                    'meta' => 'missing production or incident evidence mismatch',
                    'tone' => 'warning',
                    'icon' => 'warning',
                ],
                [
                    'title' => 'Production records',
                    'value' => (string) $rows->sum('productions_count'),
                    'suffix' => 'entries',
                    'meta' => 'cross-check surface for reconciliation workflows',
                    'tone' => 'success',
                    'icon' => 'bar_chart',
                ],
            ],
            'frontSummary' => $frontSummary,
            'rows' => $filteredRows,
        ]);
    }

    private function resolveState(string $status, int $productionsCount, int $incidentsCount, int $evidencesCount): string
    {
        if ($productionsCount === 0 || $evidencesCount < $incidentsCount) {
            return 'attention';
        }

        if ($status === 'closed') {
            return 'ready';
        }

        return 'in_progress';
    }

    private function resolveVarianceNote(int $productionsCount, int $incidentsCount, int $evidencesCount): string
    {
        if ($productionsCount === 0) {
            return 'missing production capture';
        }

        if ($evidencesCount < $incidentsCount) {
            return 'incident evidence gap';
        }

        if ($incidentsCount === 0) {
            return 'clean operational record';
        }

        return 'supported by evidence';
    }
}
