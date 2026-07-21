<?php

namespace App\Filament\Pages;

use App\Modules\SupplyChain\Support\SupplyChainReportingAggregator;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class SupplyChainReporting extends Page
{
    protected string $view = 'filament.pages.supply-chain-reporting';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 12;

    protected static ?string $slug = 'reporting/supply-chain';

    public function getSummary(): array
    {
        return app(SupplyChainReportingAggregator::class)->build();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('reporting.supply_chain.view')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.supply_chain_reporting.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.reporting');
    }

    public function getTitle(): string|Htmlable
    {
        return __('panel.supply_chain_reporting.title');
    }
}
