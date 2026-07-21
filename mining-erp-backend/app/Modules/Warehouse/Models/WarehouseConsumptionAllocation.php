<?php

namespace App\Modules\Warehouse\Models;

use App\Modules\Assets\Models\EquipmentConsumption;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseConsumptionAllocation extends Model
{
    protected $fillable = [
        'equipment_consumption_id',
        'destination_type',
        'destination_reference',
        'quantity',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
        ];
    }

    public function equipmentConsumption(): BelongsTo
    {
        return $this->belongsTo(EquipmentConsumption::class);
    }
}
