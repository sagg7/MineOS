<?php

namespace App\Filament\Pages;

use App\Modules\Compliance\Support\ComplianceReportingAggregator;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class ComplianceReporting extends Page
{
    protected string $view = 'filament.pages.compliance-reporting';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 13;

    protected static ?string $slug = 'reporting/compliance';

    public function getSummary(): array
    {
        return app(ComplianceReportingAggregator::class)->build();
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
