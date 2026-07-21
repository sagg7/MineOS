<?php

namespace App\Filament\Pages;

use App\Filament\Resources\EnvironmentalFindings\EnvironmentalFindingResource;
use App\Filament\Resources\OperationalPayments\OperationalPaymentResource;
use App\Filament\Resources\PayrollAcknowledgements\PayrollAcknowledgementResource;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Filament\Resources\WarehouseRequisitions\WarehouseRequisitionResource;
use App\Models\WorkflowNotification;
use App\Modules\Environment\Models\EnvironmentalFinding;
use App\Modules\Payments\Models\OperationalPayment;
use App\Modules\Payments\Models\PayrollAcknowledgement;
use App\Modules\Purchasing\Models\PurchaseRequest;
use App\Modules\Warehouse\Models\WarehouseRequisition;
use App\Shared\Application\WorkflowNotifier;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use UnitEnum;

class ActionCenter extends Page
{
    protected string $view = 'filament.pages.action-center';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?int $navigationSort = 15;

    protected static ?string $slug = 'operations/action-center';

    public function getCriticalNotificationCount(): int
    {
        return WorkflowNotification::query()
            ->where('user_id', auth()->id())
            ->whereNull('read_at')
            ->where('severity', 'danger')
            ->count();
    }

    public function getQueues(): array
    {
        return [
            'payments' => PayrollAcknowledgement::query()
                ->with('line.shift')
                ->where('status', 'pending')
                ->latest('id')
                ->get(),
            'warehouse' => WarehouseRequisition::query()
                ->whereIn('status', ['draft', 'approved', 'dispatched'])
                ->latest('id')
                ->get(['id', 'request_code', 'front_id', 'status', 'required_on']),
            'purchases' => PurchaseRequest::query()
                ->whereIn('status', ['pending', 'approved', 'ordered'])
                ->latest('id')
                ->get(['id', 'request_code', 'vendor_name', 'status', 'needed_on', 'estimated_total', 'management_approved_at']),
            'compliance' => EnvironmentalFinding::query()
                ->whereIn('status', ['open', 'in_progress'])
                ->orderByRaw("CASE WHEN severity = 'critical' THEN 0 ELSE 1 END")
                ->latest('id')
                ->get(['id', 'front_id', 'finding_type', 'severity', 'status']),
            'notifications' => auth()->user()
                ? app(WorkflowNotifier::class)->unreadFor(auth()->user())->take(8)
                : collect(),
        ];
    }

    public function getMetrics(): array
    {
        $queues = $this->getQueues();

        return [
            'payments' => $this->countRows($queues['payments']),
            'warehouse' => $this->countRows($queues['warehouse']),
            'purchases' => $this->countRows($queues['purchases']),
            'compliance' => $this->countRows($queues['compliance']),
            'notifications' => $this->countRows($queues['notifications']),
        ];
    }

    public function getRowUrl(string $queue, mixed $row): ?string
    {
        return match ($queue) {
            'payments' => $row instanceof PayrollAcknowledgement ? PayrollAcknowledgementResource::getUrl('edit', ['record' => $row]) : ($row instanceof OperationalPayment ? OperationalPaymentResource::getUrl('edit', ['record' => $row]) : null),
            'warehouse' => $row instanceof WarehouseRequisition ? WarehouseRequisitionResource::getUrl('edit', ['record' => $row]) : null,
            'purchases' => $row instanceof PurchaseRequest ? PurchaseRequestResource::getUrl('edit', ['record' => $row]) : null,
            'compliance' => $row instanceof EnvironmentalFinding ? EnvironmentalFindingResource::getUrl('edit', ['record' => $row]) : null,
            'notifications' => $row instanceof WorkflowNotification ? $row->action_url : null,
            default => null,
        };
    }

    public function badgeClassForStatus(?string $status): string
    {
        return match ($status) {
            'signed' => 'mineos-badge mineos-badge-success',
            'approved', 'received', 'closed' => 'mineos-badge mineos-badge-success',
            'dispatched', 'ordered', 'in_progress' => 'mineos-badge mineos-badge-info',
            'critical', 'rejected', 'cancelled', 'danger' => 'mineos-badge mineos-badge-danger',
            default => 'mineos-badge mineos-badge-warning',
        };
    }

    private function countRows(Collection $rows): int
    {
        return $rows->count();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('operations.action_center.view')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.action_center.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public function getTitle(): string|Htmlable
    {
        return __('panel.action_center.title');
    }
}
