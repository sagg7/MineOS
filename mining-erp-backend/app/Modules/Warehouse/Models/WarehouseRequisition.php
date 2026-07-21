<?php

namespace App\Modules\Warehouse\Models;

use App\Models\User;
use App\Filament\Resources\WarehouseRequisitions\WarehouseRequisitionResource;
use App\Modules\Purchasing\Models\PurchaseRequest;
use App\Shared\Application\GenerateDocumentCode;
use App\Shared\Application\WorkflowNotifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class WarehouseRequisition extends Model
{
    protected $fillable = [
        'request_code',
        'front_id',
        'item_name',
        'quantity',
        'unit',
        'status',
        'required_on',
        'notes',
        'evidence_notes',
        'responsible_name',
        'requested_by',
        'approved_by',
        'approved_at',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'required_on' => 'date',
            'approved_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $requisition): void {
            if (blank($requisition->request_code)) {
                $requisition->request_code = app(GenerateDocumentCode::class)
                    ->handle(self::class, 'request_code', 'REQ');
            }

            $requisition->status = $requisition->status ?: 'draft';
        });

        static::saving(function (self $requisition): void {
            if (filled($requisition->approved_by) && blank($requisition->approved_at)) {
                $requisition->approved_at = now();
            }

            if ($requisition->status === 'received' && blank($requisition->received_at)) {
                $requisition->received_at = now();
            }
        });
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class);
    }

    public function approve(?int $approvedBy = null): void
    {
        $this->fill([
            'status' => 'approved',
            'approved_by' => $approvedBy,
            'approved_at' => now(),
        ]);

        $this->save();

        app(WorkflowNotifier::class)->notifyUsersWithPermissions(
            permissionNames: ['purchases.requests.view', 'purchases.requests.update'],
            title: __('panel.notifications.templates.warehouse_approved_title', ['code' => $this->request_code]),
            body: __('panel.notifications.templates.warehouse_approved_body', ['front' => $this->front_id ?? __('panel.common.na')]),
            domain: 'warehouse',
            severity: 'info',
            actionUrl: WarehouseRequisitionResource::getUrl('edit', ['record' => $this]),
        );
    }

    public function dispatch(): void
    {
        if (blank($this->evidence_notes)) {
            throw ValidationException::withMessages([
                'evidence_notes' => __('panel.resources.warehouse.validation.evidence_required_dispatch'),
            ]);
        }

        $this->fill([
            'status' => 'dispatched',
        ]);

        $this->save();
    }

    public function receive(): void
    {
        if (blank($this->evidence_notes)) {
            throw ValidationException::withMessages([
                'evidence_notes' => __('panel.resources.warehouse.validation.evidence_required_receive'),
            ]);
        }

        $this->fill([
            'status' => 'received',
            'received_at' => now(),
        ]);

        $this->save();
    }
}
