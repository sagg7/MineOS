<?php

namespace App\Filament\Widgets;

use App\Modules\Environment\Models\EnvironmentalFinding;
use App\Modules\Payments\Models\OperationalPayment;
use App\Modules\Purchasing\Models\PurchaseRequest;
use App\Modules\Topography\Models\TopographyConciliation;
use App\Modules\Warehouse\Models\WarehouseRequisition;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ExtendedModulesOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make(__('panel.dashboard.extended.pending_conciliations'), (string) TopographyConciliation::query()->where('status', 'pending')->count())
                ->description(__('panel.dashboard.extended.pending_conciliations_copy'))
                ->color('warning'),
            Stat::make(__('panel.dashboard.extended.pending_payments'), (string) OperationalPayment::query()->where('status', 'draft')->count())
                ->description(__('panel.dashboard.extended.pending_payments_copy'))
                ->color('primary'),
            Stat::make(__('panel.dashboard.extended.supply_chain_queue'), (string) (WarehouseRequisition::query()->whereIn('status', ['requested', 'dispatched'])->count() + PurchaseRequest::query()->where('status', 'pending')->count()))
                ->description(__('panel.dashboard.extended.supply_chain_queue_copy'))
                ->color('info'),
            Stat::make(__('panel.dashboard.extended.open_environment_findings'), (string) EnvironmentalFinding::query()->whereIn('status', ['open', 'in_progress'])->count())
                ->description(__('panel.dashboard.extended.open_environment_findings_copy'))
                ->color('danger'),
            Stat::make(__('panel.dashboard.extended.critical_findings'), (string) EnvironmentalFinding::query()->where('severity', 'critical')->whereIn('status', ['open', 'in_progress'])->count())
                ->description(__('panel.dashboard.extended.critical_findings_copy'))
                ->color('danger'),
        ];
    }
}
