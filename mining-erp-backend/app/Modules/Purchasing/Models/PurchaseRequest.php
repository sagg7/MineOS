<?php

namespace App\Modules\Purchasing\Models;

use App\Models\User;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Modules\Warehouse\Models\WarehouseRequisition;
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
        'unit',
        'status',
        'needed_on',
        'notes',
        'requested_by',
        'approved_by',
        'approved_at',
        'buyer_user_id',
        'ordered_at',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'needed_on' => 'date',
            'approved_at' => 'datetime',
            'ordered_at' => 'date',
            'received_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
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

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function order(?int $buyerUserId = null): void
    {
        if (blank($this->approved_at)) {
            throw ValidationException::withMessages([
                'approved_at' => __('panel.resources.purchases.validation.approval_required_order'),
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
    }
}
