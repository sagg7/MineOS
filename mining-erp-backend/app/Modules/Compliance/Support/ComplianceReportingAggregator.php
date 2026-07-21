<?php

namespace App\Modules\Compliance\Support;

use App\Models\SafetyTalk;
use App\Models\TrainingSession;
use App\Modules\Environment\Models\EnvironmentalFinding;
use App\Modules\Topography\Models\TopographyConciliation;
use Illuminate\Support\Collection;

final class ComplianceReportingAggregator
{
    /**
     * @return array{
     *   metrics: array<string, int>,
     *   front_totals: Collection<int, array<string, int|string>>
     * }
     */
    public function build(): array
    {
        $findings = EnvironmentalFinding::query()->latest('id')->get();
        $conciliations = TopographyConciliation::query()->withCount('shifts')->latest('id')->get();
        $safetyTalks = SafetyTalk::query()->latest('id')->get();
        $trainings = TrainingSession::query()->withCount('attendees')->latest('id')->get();

        return [
            'metrics' => [
                'open_findings' => $findings->whereIn('status', ['open', 'in_progress'])->count(),
                'closed_findings' => $findings->where('status', 'closed')->count(),
                'critical_findings' => $findings->where('severity', 'critical')->count(),
                'pending_conciliations' => $conciliations->where('status', 'pending')->count(),
                'conciliated_conciliations' => $conciliations->where('status', 'conciliated')->count(),
                'topography_shift_links' => (int) $conciliations->sum('shifts_count'),
                'safety_talks' => $safetyTalks->count(),
                'onboarding_attendance' => (int) $trainings->where('is_onboarding', true)->sum('attendees_count'),
            ],
            'front_totals' => $findings
                ->groupBy(fn (EnvironmentalFinding $finding): string => $finding->front_id ?: __('panel.common.na'))
                ->map(fn (Collection $group, string $frontId): array => [
                    'front_id' => $frontId,
                    'findings' => $group->count(),
                    'open' => $group->whereIn('status', ['open', 'in_progress'])->count(),
                    'critical' => $group->where('severity', 'critical')->count(),
                ])
                ->sortByDesc('findings')
                ->values(),
        ];
    }
}
