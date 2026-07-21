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
                ['label' => 'Todos', 'value' => 'all'],
                ['label' => 'Listos', 'value' => 'ready'],
                ['label' => 'Atencion', 'value' => 'attention'],
                ['label' => 'En proceso', 'value' => 'in_progress'],
            ],
            'metrics' => [
                [
                    'title' => 'Listos para conciliar',
                    'value' => (string) $rows->where('validation_state', 'ready')->count(),
                    'suffix' => 'turnos',
                    'meta' => 'cerrados y soportados por produccion mas evidencia',
                    'tone' => 'success',
                    'icon' => 'task_alt',
                ],
                [
                    'title' => 'Revisiones aprobadas',
                    'value' => (string) $rows->where('review_decision', 'approved')->count(),
                    'suffix' => 'revisiones',
                    'meta' => 'revision humana cerrada con aprobacion',
                    'tone' => 'success',
                    'icon' => 'verified',
                ],
                [
                    'title' => 'Requieren atencion',
                    'value' => (string) $rows->where('validation_state', 'attention')->count(),
                    'suffix' => 'alertas',
                    'meta' => 'falta produccion o evidencia contra incidencias',
                    'tone' => 'warning',
                    'icon' => 'warning',
                ],
                [
                    'title' => 'Registros de produccion',
                    'value' => (string) $rows->sum('productions_count'),
                    'suffix' => 'registros',
                    'meta' => 'base de cruce para flujos de conciliacion',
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
            return 'falta captura de produccion';
        }

        if ($evidencesCount < $incidentsCount) {
            return 'faltan evidencias de incidencia';
        }

        if ($incidentsCount === 0) {
            return 'registro operativo limpio';
        }

        return 'soportado con evidencia';
    }
}
