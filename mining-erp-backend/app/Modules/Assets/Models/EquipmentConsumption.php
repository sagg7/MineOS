<?php

namespace App\Modules\Assets\Models;

use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Warehouse\Models\WarehouseConsumptionAllocation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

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

    public function allocations(): HasMany
    {
        return $this->hasMany(WarehouseConsumptionAllocation::class);
    }

    /**
     * @param  array<int, array<string, mixed>>  $allocations
     */
    public static function assertValidAllocations(float $totalQuantity, array $allocations): void
    {
        if ($allocations === []) {
            throw ValidationException::withMessages([
                'allocations' => __('panel.resources.equipment.validation.allocations_required'),
            ]);
        }

        $sum = 0.0;

        foreach ($allocations as $index => $allocation) {
            $position = $index + 1;
            $destinationType = (string) ($allocation['destination_type'] ?? '');
            $destinationReference = trim((string) ($allocation['destination_reference'] ?? ''));
            $quantity = (float) ($allocation['quantity'] ?? 0);

            if ($destinationType === '') {
                throw ValidationException::withMessages([
                    "allocations.{$index}.destination_type" => __('panel.resources.equipment.validation.destination_type_required', ['position' => $position]),
                ]);
            }

            if ($destinationReference === '') {
                throw ValidationException::withMessages([
                    "allocations.{$index}.destination_reference" => __('panel.resources.equipment.validation.destination_reference_required', ['position' => $position]),
                ]);
            }

            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    "allocations.{$index}.quantity" => __('panel.resources.equipment.validation.destination_quantity_required', ['position' => $position]),
                ]);
            }

            $sum += $quantity;
        }

        if (round($sum, 2) !== round($totalQuantity, 2)) {
            throw ValidationException::withMessages([
                'allocations' => __('panel.resources.equipment.validation.allocations_total_mismatch', [
                    'expected' => number_format($totalQuantity, 2, '.', ''),
                    'actual' => number_format($sum, 2, '.', ''),
                ]),
            ]);
        }
    }
}
