<?php

namespace App\Filament\Widgets;

use App\Modules\Operations\Models\Shift;
use Filament\Widgets\ChartWidget;

class ShiftStatusChart extends ChartWidget
{
    protected ?string $heading = null;

    public function getHeading(): ?string
    {
        return __('panel.dashboard.chart.heading');
    }

    protected function getData(): array
    {
        $records = Shift::query()
            ->selectRaw('DATE(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->limit(7)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => __('panel.dashboard.chart.dataset'),
                    'data' => $records->pluck('total')->all(),
                    'borderColor' => '#ea580c',
                    'backgroundColor' => 'rgba(234, 88, 12, 0.12)',
                ],
            ],
            'labels' => $records->pluck('day')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
