<?php

namespace App\Filament\Pages;

use App\Modules\Purchasing\Models\PurchaseRequest;
use App\Modules\Warehouse\Models\WarehouseRequisition;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class SupplyChainReporting extends Page
{
    protected string $view = 'filament.pages.supply-chain-reporting';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 12;

    protected static ?string $slug = 'reporting/supply-chain';

    public function getSummary(): array
    {
        $requisitions = WarehouseRequisition::query()->latest('id')->get();
        $purchases = PurchaseRequest::query()->latest('id')->get();

        return [
            'approved_requisitions' => $requisitions->where('status', 'approved')->count(),
            'dispatched_requisitions' => $requisitions->where('status', 'dispatched')->count(),
            'received_requisitions' => $requisitions->where('status', 'received')->count(),
            'pending_purchases' => $purchases->where('status', 'pending')->count(),
            'approved_purchases' => $purchases->where('status', 'approved')->count(),
            'ordered_purchases' => $purchases->where('status', 'ordered')->count(),
            'received_purchases' => $purchases->where('status', 'received')->count(),
            'front_totals' => $requisitions
                ->groupBy('front_id')
                ->map(fn ($group, $frontId): array => [
                    'front_id' => $frontId ?: __('panel.common.na'),
                    'requisitions' => $group->count(),
                    'pending' => $group->whereIn('status', ['draft', 'approved', 'dispatched'])->count(),
                    'received' => $group->where('status', 'received')->count(),
                ])
                ->sortByDesc('requisitions')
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
