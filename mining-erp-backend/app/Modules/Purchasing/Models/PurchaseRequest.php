<?php

namespace App\Modules\Purchasing\Models;

use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Models\User;
use App\Modules\Warehouse\Models\WarehouseRequisition;
use App\Shared\Application\GenerateDocumentCode;
use App\Shared\Application\WorkflowNotifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class PurchaseRequest extends Model
{
    protected $fillable = [
        'warehouse_requisition_id',
        'request_code',
        'vendor_name',
        'item_name',
        'quantity',
        'unit_price',
        'estimated_total',
        'unit',
        'status',
        'needed_on',
        'notes',
        'requested_by',
        'approved_by',
        'approved_at',
        'management_approved_by',
        'management_approved_at',
        'buyer_user_id',
        'ordered_at',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'estimated_total' => 'decimal:2',
            'needed_on' => 'date',
            'approved_at' => 'datetime',
            'management_approved_at' => 'datetime',
            'ordered_at' => 'date',
            'received_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $request): void {
            if (blank($request->request_code)) {
                $request->request_code = app(GenerateDocumentCode::class)
                    ->handle(self::class, 'request_code', 'COMP');
            }

            $request->status = $request->status ?: 'pending';
        });

        static::saving(function (self $request): void {
            if (filled($request->warehouse_requisition_id)) {
                $requisition = $request->warehouseRequisition()->first();

                if ($requisition) {
                    $request->item_name = filled($request->item_name) ? $request->item_name : $requisition->item_name;
                    $request->unit = filled($request->unit) ? $request->unit : $requisition->unit;
                    $request->quantity = ((float) ($request->quantity ?? 0) > 0) ? $request->quantity : $requisition->quantity;
                    $request->needed_on = filled($request->needed_on) ? $request->needed_on : $requisition->required_on;
                }
            }

            $request->estimated_total = round(
                (float) ($request->quantity ?? 0) * (float) ($request->unit_price ?? 0),
                2,
            );

            if ($request->status === 'ordered' && blank($request->ordered_at)) {
                $request->ordered_at = now()->toDateString();
            }

            if ($request->status === 'received' && blank($request->received_at)) {
                $request->received_at = now()->toDateString();
            }
        });
    }

    public function warehouseRequisition(): BelongsTo
    {
        return $this->belongsTo(WarehouseRequisition::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function managementApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'management_approved_by');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function requiresManagementApproval(): bool
    {
        return (float) ($this->estimated_total ?? 0) >= self::managementApprovalThreshold();
    }

    public static function managementApprovalThreshold(): float
    {
        return (float) config('purchasing.management_approval_threshold', 25000);
    }

    public function currentBlockerStage(): string
    {
        if ($this->status === 'cancelled') {
            return 'cancelled';
        }

        if ($this->status === 'received') {
            return 'completed';
        }

        if (blank($this->approved_at)) {
            return 'resident_approval';
        }

        if ($this->requiresManagementApproval() && blank($this->management_approved_at)) {
            return 'management_approval';
        }

        if ($this->status === 'approved') {
            return 'buyer_ordering';
        }

        if ($this->status === 'ordered') {
            return 'warehouse_reception';
        }

        return 'in_progress';
    }

    public function order(?int $buyerUserId = null): void
    {
        if (blank($this->approved_at)) {
            throw ValidationException::withMessages([
                'approved_at' => __('panel.resources.purchases.validation.approval_required_order'),
            ]);
        }

        if ($this->requiresManagementApproval() && blank($this->management_approved_at)) {
            throw ValidationException::withMessages([
                'management_approved_at' => __('panel.resources.purchases.validation.management_approval_required_order'),
            ]);
        }

        $this->fill([
            'status' => 'ordered',
            'buyer_user_id' => $buyerUserId ?: $this->buyer_user_id,
            'ordered_at' => now()->toDateString(),
        ]);

        $this->save();

        app(WorkflowNotifier::class)->notifyUsersWithPermissions(
            permissionNames: ['warehouse.requisitions.view', 'warehouse.requisitions.update'],
            title: __('panel.notifications.templates.purchase_ordered_title', ['code' => $this->request_code]),
            body: __('panel.notifications.templates.purchase_ordered_body', ['vendor' => $this->vendor_name ?? __('panel.common.na')]),
            domain: 'purchases',
            severity: 'info',
            actionUrl: PurchaseRequestResource::getUrl('edit', ['record' => $this]),
        );
    }

    public function receive(): void
    {
        if (blank($this->notes)) {
            throw ValidationException::withMessages([
                'notes' => __('panel.resources.purchases.validation.evidence_required_receive'),
            ]);
        }

        $this->fill([
            'status' => 'received',
            'received_at' => now()->toDateString(),
        ]);

        $this->save();
    }

    public function cancel(): void
    {
        $this->fill([
            'status' => 'cancelled',
        ]);

        $this->save();
    }

    public function approve(?int $approvedBy = null): void
    {
        $this->fill([
            'status' => 'approved',
            'approved_by' => $approvedBy,
            'approved_at' => now(),
        ]);

        $this->save();

        if ($this->requiresManagementApproval() && blank($this->management_approved_at)) {
            app(WorkflowNotifier::class)->notifyUsersWithPermissions(
                permissionNames: ['purchases.requests.update', 'reporting.supply_chain.view'],
                title: __('panel.notifications.templates.purchase_management_required_title', ['code' => $this->request_code]),
                body: __('panel.notifications.templates.purchase_management_required_body', ['total' => number_format((float) $this->estimated_total, 2)]),
                domain: 'purchases',
                severity: 'warning',
                actionUrl: PurchaseRequestResource::getUrl('edit', ['record' => $this]),
            );
        }
    }

    public function approveManagement(?int $approvedBy = null): void
    {
        $this->fill([
            'management_approved_by' => $approvedBy,
            'management_approved_at' => now(),
        ]);

        $this->save();

        app(WorkflowNotifier::class)->notifyUsersWithPermissions(
            permissionNames: ['warehouse.requisitions.view', 'purchases.requests.update'],
            title: __('panel.notifications.templates.purchase_management_approved_title', ['code' => $this->request_code]),
            body: __('panel.notifications.templates.purchase_management_approved_body', ['vendor' => $this->vendor_name ?? __('panel.common.na')]),
            domain: 'purchases',
            severity: 'info',
            actionUrl: PurchaseRequestResource::getUrl('edit', ['record' => $this]),
        );
    }
}
