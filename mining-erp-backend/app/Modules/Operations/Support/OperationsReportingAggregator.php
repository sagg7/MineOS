<?php

namespace App\Modules\Operations\Support;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftProduction;
use Illuminate\Support\Collection;

final class OperationsReportingAggregator
{
    /**
     * @param  array{
     *     status?: string|null,
     *     front_id?: string|null,
     *     date_from?: string|null,
     *     date_to?: string|null,
     *     only_evidence_gaps?: bool
     * }  $filters
     * @return array{
     *     filters: array<string, bool|string|null>,
     *     metrics: array<string, int|float>,
     *     hero: array<string, mixed>,
     *     frontSummary: Collection<int, array<string, int|string>>,
     *     trend: Collection<int, array<string, int|string>>,
     *     productivity: Collection<int, array<string, float|int|string|null>>,
     *     trendPeak: int
     * }
     */
    public function build(array $filters = []): array
    {
        $normalizedFilters = [
            'status' => $filters['status'] ?: null,
            'front_id' => $filters['front_id'] ?: null,
            'date_from' => $filters['date_from'] ?: null,
            'date_to' => $filters['date_to'] ?: null,
            'only_evidence_gaps' => (bool) ($filters['only_evidence_gaps'] ?? false),
        ];

        $shifts = $this->filteredShifts($normalizedFilters);

        $frontSummary = $shifts
            ->groupBy('front_id')
            ->map(fn ($group, $frontId): array => [
                'front_id' => $frontId,
                'shifts' => $group->count(),
                'segments' => $group->sum('segments_count'),
                'closed' => $group->where('status', 'closed')->count(),
                'open' => $group->where('status', 'open')->count(),
                'blasting_reports' => $group->filter(fn (Shift $shift): bool => $shift->blastingReport !== null)->count(),
                'haulage_records' => $group->sum('haulage_records_count'),
                'topography_links' => $group->sum('topography_conciliations_count'),
                'productions' => $group->sum('productions_count'),
                'incidents' => $group->sum('incidents_count'),
                'evidences' => $group->sum('evidences_count'),
                'evidence_gap' => $group->sum(
                    fn (Shift $shift): int => max(0, $shift->incidents_count - $shift->evidences_count),
                ),
                'approved' => $group->filter(fn (Shift $shift): bool => $shift->validation?->decision === 'approved')->count(),
            ])
            ->sortByDesc(fn (array $row): int => $row['productions'] + $row['closed'])
            ->values();

        $trend = $shifts
            ->groupBy(fn (Shift $shift): string => $shift->created_at?->toDateString() ?? 'unknown')
            ->map(fn ($group, string $date): array => [
                'date' => $date,
                'day' => $date,
                'shifts' => $group->count(),
                'segments' => $group->sum('segments_count'),
                'closed' => $group->where('status', 'closed')->count(),
                'closures' => $group->where('status', 'closed')->count(),
                'blasting_reports' => $group->filter(fn (Shift $shift): bool => $shift->blastingReport !== null)->count(),
                'haulage_records' => $group->sum('haulage_records_count'),
                'productions' => $group->sum('productions_count'),
                'incidents' => $group->sum('incidents_count'),
                'evidences' => $group->sum('evidences_count'),
            ])
            ->sortBy('date')
            ->values();

        $closedCount = $shifts->where('status', 'closed')->count();
        $evidenceGap = $shifts->sum(
            fn (Shift $shift): int => max(0, $shift->incidents_count - $shift->evidences_count),
        );

        return [
            'filters' => $normalizedFilters,
            'metrics' => [
                'shifts' => $shifts->count(),
                'open' => $shifts->where('status', 'open')->count(),
                'closed' => $closedCount,
                'segments' => $shifts->sum('segments_count'),
                'blasting_reports' => $shifts->filter(fn (Shift $shift): bool => $shift->blastingReport !== null)->count(),
                'haulage_records' => $shifts->sum('haulage_records_count'),
                'topography_links' => $shifts->sum('topography_conciliations_count'),
                'closure_rate' => $shifts->isEmpty() ? 0 : (int) round(($closedCount / $shifts->count()) * 100),
                'productions' => $shifts->sum('productions_count'),
                'incidents' => $shifts->sum('incidents_count'),
                'evidences' => $shifts->sum('evidences_count'),
                'evidence_gap' => $evidenceGap,
                'approved' => $shifts->filter(fn (Shift $shift): bool => $shift->validation?->decision === 'approved')->count(),
            ],
            'hero' => [
                'shift_count' => $shifts->count(),
                'closure_rate' => $shifts->isEmpty() ? 0 : (int) round(($closedCount / $shifts->count()) * 100),
                'open_count' => $shifts->where('status', 'open')->count(),
                'top_front' => $frontSummary->first(),
                'trend_span' => [$trend->first()['date'] ?? null, $trend->last()['date'] ?? null],
            ],
            'frontSummary' => $frontSummary,
            'trend' => $trend,
            'productivity' => $this->productivityByMetricUnit($shifts),
            'trendPeak' => max(1, (int) $trend->max('productions')),
        ];
    }

    /**
     * @param  array<string, bool|string|null>  $filters
     * @return Collection<int, Shift>
     */
    private function filteredShifts(array $filters): Collection
    {
        $query = Shift::query()
            ->with(['validation', 'blastingReport'])
            ->withCount(['incidents', 'evidences', 'productions', 'segments', 'haulageRecords', 'topographyConciliations'])
            ->oldest('created_at');

        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }

        if ($filters['front_id']) {
            $query->where('front_id', $filters['front_id']);
        }

        if ($filters['date_from']) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to']) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $shifts = $query->get();

        if ($filters['only_evidence_gaps']) {
            return $shifts
                ->filter(fn (Shift $shift): bool => $shift->evidences_count < $shift->incidents_count)
                ->values();
        }

        return $shifts;
    }

    /**
     * @param  Collection<int, Shift>  $shifts
     * @return Collection<int, array<string, float|int|string|null>>
     */
    private function productivityByMetricUnit(Collection $shifts): Collection
    {
        $shiftIds = $shifts->pluck('id')->filter()->values();

        if ($shiftIds->isEmpty()) {
            return collect();
        }

        return ShiftProduction::query()
            ->selectRaw('metric_type, unit, COUNT(*) as entries, COUNT(DISTINCT shift_id) as shifts, COUNT(DISTINCT shifts.front_id) as fronts, SUM(quantity) as total_quantity, AVG(quantity) as average_quantity, MAX(shift_productions.created_at) as latest_entry_at')
            ->join('shifts', 'shifts.id', '=', 'shift_productions.shift_id')
            ->whereIn('shift_productions.shift_id', $shiftIds->all())
            ->groupBy('metric_type', 'unit')
            ->orderByDesc('total_quantity')
            ->get()
            ->map(fn (ShiftProduction $production): array => [
                'metric_type' => $production->getAttribute('metric_type'),
                'unit' => $production->getAttribute('unit'),
                'entries' => (int) $production->getAttribute('entries'),
                'shifts' => (int) $production->getAttribute('shifts'),
                'fronts' => (int) $production->getAttribute('fronts'),
                'total_quantity' => (float) $production->getAttribute('total_quantity'),
                'average_quantity' => (float) $production->getAttribute('average_quantity'),
                'latest_entry_at' => $production->getAttribute('latest_entry_at'),
            ])
            ->values();
    }
}
