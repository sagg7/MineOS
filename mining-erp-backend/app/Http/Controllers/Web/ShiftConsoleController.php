<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Models\Shift;
use App\Shared\Support\Web\ForgeNavigation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class ShiftConsoleController extends Controller
{
    public function index(Request $request): View
    {
        $selectedStatus = $request->string('status')->toString();

        $shiftsQuery = Shift::query()
            ->withCount(['incidents', 'evidences', 'productions'])
            ->latest('id');

        if (in_array($selectedStatus, ['open', 'closed'], true)) {
            $shiftsQuery->where('status', $selectedStatus);
        } else {
            $selectedStatus = 'all';
        }

        $shifts = $shiftsQuery
            ->paginate(12)
            ->withQueryString();

        return view('operations/shifts/index', [
            'navigation' => ForgeNavigation::primary('operations.shifts.index'),
            'shifts' => $shifts,
            'selectedStatus' => $selectedStatus,
            'filters' => [
                ['label' => 'Todos los turnos', 'value' => 'all'],
                ['label' => 'Solo abiertos', 'value' => 'open'],
                ['label' => 'Solo cerrados', 'value' => 'closed'],
            ],
            'metrics' => [
                [
                    'title' => 'Turnos registrados',
                    'value' => (string) Shift::query()->count(),
                    'suffix' => 'total',
                    'meta' => 'consola web leyendo datos productivos',
                    'tone' => 'success',
                    'icon' => 'layers',
                ],
                [
                    'title' => 'Turnos abiertos',
                    'value' => (string) Shift::query()->where('status', 'open')->count(),
                    'suffix' => 'activos',
                    'meta' => 'operadores aun capturando incidencias y produccion',
                    'tone' => 'warning',
                    'icon' => 'lock_open',
                ],
                [
                    'title' => 'Turnos cerrados',
                    'value' => (string) Shift::query()->where('status', 'closed')->count(),
                    'suffix' => 'cerrados',
                    'meta' => 'listos para conciliacion y reportes',
                    'tone' => 'success',
                    'icon' => 'task_alt',
                ],
                [
                    'title' => 'Registros productivos',
                    'value' => (string) Shift::query()
                        ->withCount('productions')
                        ->get()
                        ->sum('productions_count'),
                    'suffix' => 'registros',
                    'meta' => 'capturados desde el flujo movil',
                    'tone' => 'success',
                    'icon' => 'bar_chart',
                ],
            ],
        ]);
    }

    public function show(Shift $shift): View
    {
        $shift->load([
            'incidents',
            'evidences.incident',
            'productions',
            'validation.reviewer',
        ]);

        return view('operations/shifts/show', [
            'navigation' => ForgeNavigation::primary('operations.shifts.index'),
            'shift' => $shift,
            'validationState' => $this->resolveValidationState($shift),
            'varianceNote' => $this->resolveVarianceNote($shift),
            'metrics' => [
                [
                    'title' => 'Incidents',
                    'value' => (string) $shift->incidents->count(),
                    'suffix' => 'records',
                    'meta' => 'field issues reported for this shift',
                    'tone' => $shift->incidents->isEmpty() ? 'success' : 'warning',
                    'icon' => 'warning',
                ],
                [
                    'title' => 'Evidencias',
                    'value' => (string) $shift->evidences->count(),
                    'suffix' => 'archivos',
                    'meta' => 'soporte y documentos cargados',
                    'tone' => 'success',
                    'icon' => 'attach_file',
                ],
                [
                    'title' => 'Produccion',
                    'value' => (string) $shift->productions->count(),
                    'suffix' => 'registros',
                    'meta' => 'avance capturado para conciliacion',
                    'tone' => $shift->productions->isEmpty() ? 'warning' : 'success',
                    'icon' => 'bar_chart',
                ],
                [
                    'title' => 'Revision',
                    'value' => $this->decisionLabel($shift->validation?->decision ?? 'pending'),
                    'suffix' => null,
                    'meta' => $shift->validation?->reviewer?->name
                        ? 'revisado por '.$shift->validation->reviewer->name
                        : 'pendiente de decision de validacion',
                    'tone' => $shift->validation?->decision === 'approved' ? 'success' : 'warning',
                    'icon' => 'rule',
                ],
            ],
        ]);
    }

    private function resolveValidationState(Shift $shift): string
    {
        if ($shift->productions->isEmpty() || $shift->evidences->count() < $shift->incidents->count()) {
            return 'attention';
        }

        if ($shift->status === 'closed') {
            return 'ready';
        }

        return 'in_progress';
    }

    private function resolveVarianceNote(Shift $shift): string
    {
        if ($shift->productions->isEmpty()) {
            return 'falta captura de produccion';
        }

        if ($shift->evidences->count() < $shift->incidents->count()) {
            return 'faltan evidencias de incidencia';
        }

        if ($shift->incidents->isEmpty()) {
            return 'registro operativo limpio';
        }

        return 'soportado con evidencia';
    }

    private function decisionLabel(string $decision): string
    {
        return match ($decision) {
            'approved' => 'aprobado',
            'rework' => 'retrabajo',
            default => 'pendiente',
        };
    }
}
