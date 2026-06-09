<?php

namespace App\Filament\Pages;

use App\Modules\Payments\Models\OperationalPayment;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class PayrollReporting extends Page
{
    protected string $view = 'filament.pages.payroll-reporting';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedCurrencyDollar;

    protected static ?int $navigationSort = 11;

    protected static ?string $slug = 'reporting/payroll';

    public function getSummary(): array
    {
        $payments = OperationalPayment::query()->latest('id')->get();

        return [
            'draft_count' => $payments->where('status', 'draft')->count(),
            'approved_count' => $payments->where('status', 'approved')->count(),
            'rejected_count' => $payments->where('status', 'rejected')->count(),
            'base_total' => round((float) $payments->sum('base_amount'), 2),
            'final_total' => round((float) $payments->sum('final_amount'), 2),
            'adjustment_total' => round((float) $payments->sum('adjustment_amount'), 2),
            'front_totals' => $payments
                ->groupBy('front_id')
                ->map(fn ($group, $frontId): array => [
                    'front_id' => $frontId ?: __('panel.common.na'),
                    'payments' => $group->count(),
                    'final_total' => round((float) $group->sum('final_amount'), 2),
                    'approved' => $group->where('status', 'approved')->count(),
                ])
                ->sortByDesc('final_total')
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
            || auth()->user()?->hasPermission('reporting.payments.view')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.payroll_reporting.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.reporting');
    }

    public function getTitle(): string|Htmlable
    {
        return __('panel.payroll_reporting.title');
    }
}
