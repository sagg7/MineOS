<?php

namespace App\Filament\Pages;

use App\Modules\Environment\Models\EnvironmentalFinding;
use App\Modules\Topography\Models\TopographyConciliation;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class ComplianceReporting extends Page
{
    protected string $view = 'filament.pages.compliance-reporting';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 13;

    protected static ?string $slug = 'reporting/compliance';

    public function getSummary(): array
    {
        $findings = EnvironmentalFinding::query()->latest('id')->get();
        $conciliations = TopographyConciliation::query()->latest('id')->get();

        return [
            'open_findings' => $findings->whereIn('status', ['open', 'in_progress'])->count(),
            'closed_findings' => $findings->where('status', 'closed')->count(),
            'critical_findings' => $findings->where('severity', 'critical')->count(),
            'pending_conciliations' => $conciliations->where('status', 'pending')->count(),
            'conciliated_conciliations' => $conciliations->where('status', 'conciliated')->count(),
            'front_totals' => $findings
                ->groupBy('front_id')
                ->map(fn ($group, $frontId): array => [
                    'front_id' => $frontId ?: __('panel.common.na'),
                    'findings' => $group->count(),
                    'open' => $group->whereIn('status', ['open', 'in_progress'])->count(),
                    'critical' => $group->where('severity', 'critical')->count(),
                ])
                ->sortByDesc('findings')
                ->values(),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('reporting.compliance.view')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.compliance_reporting.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.reporting');
    }

    public function getTitle(): string|Htmlable
    {
        return __('panel.compliance_reporting.title');
    }
}
