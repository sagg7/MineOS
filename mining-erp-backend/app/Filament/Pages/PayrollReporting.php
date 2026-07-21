<?php

namespace App\Filament\Pages;

use App\Modules\Payments\Support\PayrollReportingAggregator;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class PayrollReporting extends Page
{
    protected string $view = 'filament.pages.payroll-reporting';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?int $navigationSort = 11;

    protected static ?string $slug = 'reporting/payroll';

    public function getSummary(): array
    {
        return app(PayrollReportingAggregator::class)->build();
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
