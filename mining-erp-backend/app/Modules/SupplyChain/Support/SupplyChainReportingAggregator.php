<?php

namespace App\Modules\SupplyChain\Support;

use App\Modules\Purchasing\Models\PurchaseRequest;
use App\Modules\Warehouse\Models\WarehouseRequisition;
use Illuminate\Support\Collection;

final class SupplyChainReportingAggregator
{
    /**
     * @return array{
     *   metrics: array<string, int|float>,
     *   front_totals: Collection<int, array<string, int|float|string>>,
     *   blockers: Collection<int, array<string, int|float|string|null>>
     * }
     */
    public function build(): array
    {
        $requisitions = WarehouseRequisition::query()
            ->with('purchaseRequests')
            ->latest('id')
            ->get();
        $purchases = PurchaseRequest::query()
            ->with('warehouseRequisition')
            ->latest('id')
            ->get();

        $blockers = $purchases
            ->filter(fn (PurchaseRequest $purchase): bool => in_array($purchase->status, ['pending', 'approved', 'ordered'], true))
            ->map(function (PurchaseRequest $purchase): array {
                $stage = match (true) {
                    $purchase->status === 'pending' => 'resident',
                    $purchase->status === 'approved' && $purchase->requiresManagementApproval() && blank($purchase->management_approved_at) => 'management',
                    $purchase->status === 'approved' => 'buyer',
                    $purchase->status === 'ordered' => 'receiving',
                    default => 'unknown',
                };

                return [
                    'request_code' => $purchase->request_code,
                    'front_id' => $purchase->warehouseRequisition?->front_id,
                    'stage' => $stage,
                    'status' => $purchase->status,
                    'estimated_total' => (float) ($purchase->estimated_total ?? 0),
                    'vendor_name' => $purchase->vendor_name,
                ];
            })
            ->sortByDesc('estimated_total')
            ->values();

        return [
            'metrics' => [
                'approved_requisitions' => $requisitions->where('status', 'approved')->count(),
                'dispatched_requisitions' => $requisitions->where('status', 'dispatched')->count(),
                'received_requisitions' => $requisitions->where('status', 'received')->count(),
                'pending_purchases' => $purchases->where('status', 'pending')->count(),
                'management_pending' => $purchases->filter(fn (PurchaseRequest $purchase): bool => $purchase->status === 'approved' && $purchase->requiresManagementApproval() && blank($purchase->management_approved_at))->count(),
                'buyer_pending' => $purchases->filter(fn (PurchaseRequest $purchase): bool => $purchase->status === 'approved' && (! $purchase->requiresManagementApproval() || filled($purchase->management_approved_at)))->count(),
                'receiving_pending' => $purchases->where('status', 'ordered')->count(),
            ],
            'front_totals' => $requisitions
                ->groupBy(fn (WarehouseRequisition $requisition): string => $requisition->front_id ?: __('panel.common.na'))
                ->map(fn (Collection $group, string $frontId): array => [
                    'front_id' => $frontId,
                    'requisitions' => $group->count(),
                    'pending' => $group->whereIn('status', ['draft', 'approved', 'dispatched'])->count(),
                    'received' => $group->where('status', 'received')->count(),
                    'purchase_requests' => $group->sum(fn (WarehouseRequisition $requisition): int => $requisition->purchaseRequests->count()),
                ])
                ->sortByDesc('requisitions')
                ->values(),
            'blockers' => $blockers,
        ];
    }
}
