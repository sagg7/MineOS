<?php

namespace App\Modules\Assets\Models;

use App\Models\User;
use App\Modules\Operations\Models\Shift;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentConsumption extends Model
{
    protected $fillable = [
        'shift_id',
        'front_id',
        'equipment_name',
        'supply_name',
        'quantity',
        'unit',
        'activity',
        'notes',
        'evidence_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
