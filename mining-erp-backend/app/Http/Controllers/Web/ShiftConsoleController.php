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
                ['label' => 'All shifts', 'value' => 'all'],
                ['label' => 'Open only', 'value' => 'open'],
                ['label' => 'Closed only', 'value' => 'closed'],
            ],
            'metrics' => [
                [
                    'title' => 'Registered shifts',
                    'value' => (string) Shift::query()->count(),
                    'suffix' => 'total',
                    'meta' => 'web console now reading production data',
                    'tone' => 'success',
                    'icon' => 'layers',
                ],
                [
                    'title' => 'Open shifts',
                    'value' => (string) Shift::query()->where('status', 'open')->count(),
                    'suffix' => 'active',
                    'meta' => 'operators still capturing incidents and production',
                    'tone' => 'warning',
                    'icon' => 'lock_open',
                ],
                [
                    'title' => 'Closed shifts',
                    'value' => (string) Shift::query()->where('status', 'closed')->count(),
                    'suffix' => 'sealed',
                    'meta' => 'ready for reconciliation and downstream reports',
                    'tone' => 'success',
                    'icon' => 'task_alt',
                ],
                [
                    'title' => 'Production entries',
                    'value' => (string) Shift::query()
                        ->withCount('productions')
                        ->get()
                        ->sum('productions_count'),
                    'suffix' => 'records',
                    'meta' => 'captured from the mobile flow already in place',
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
                    'title' => 'Evidences',
                    'value' => (string) $shift->evidences->count(),
                    'suffix' => 'files',
                    'meta' => 'supporting media and documents uploaded',
                    'tone' => 'success',
                    'icon' => 'attach_file',
                ],
                [
                    'title' => 'Production',
                    'value' => (string) $shift->productions->count(),
                    'suffix' => 'entries',
                    'meta' => 'captured output used for reconciliation',
                    'tone' => $shift->productions->isEmpty() ? 'warning' : 'success',
                    'icon' => 'bar_chart',
                ],
                [
                    'title' => 'Review',
                    'value' => $shift->validation?->decision ?? 'pending',
                    'suffix' => null,
                    'meta' => $shift->validation?->reviewer?->name
                        ? 'reviewed by '.$shift->validation->reviewer->name
                        : 'waiting for validation decision',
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
            return 'missing production capture';
        }

        if ($shift->evidences->count() < $shift->incidents->count()) {
            return 'incident evidence gap';
        }

        if ($shift->incidents->isEmpty()) {
            return 'clean operational record';
        }

        return 'supported by evidence';
    }
}
