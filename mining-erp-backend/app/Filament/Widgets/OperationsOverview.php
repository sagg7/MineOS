<?php

namespace App\Filament\Widgets;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftValidation;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OperationsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make(__('panel.dashboard.stats.registered_shifts'), (string) Shift::query()->count())
                ->description(__('panel.dashboard.stats.registered_shifts_copy'))
                ->color('primary'),
            Stat::make(__('panel.dashboard.stats.open_shifts'), (string) Shift::query()->where('status', 'open')->count())
                ->description(__('panel.dashboard.stats.open_shifts_copy'))
                ->color('warning'),
            Stat::make(__('panel.dashboard.stats.closed_shifts'), (string) Shift::query()->where('status', 'closed')->count())
                ->description(__('panel.dashboard.stats.closed_shifts_copy'))
                ->color('success'),
            Stat::make(__('panel.dashboard.stats.approved_reviews'), (string) ShiftValidation::query()->where('decision', 'approved')->count())
                ->description(__('panel.dashboard.stats.approved_reviews_copy'))
                ->color('success'),
        ];
    }
}
