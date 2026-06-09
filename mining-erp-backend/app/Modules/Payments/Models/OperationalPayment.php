<?php

namespace App\Modules\Payments\Models;

use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Payments\Support\OperationalPayrollCalculator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationalPayment extends Model
{
    protected $fillable = [
        'shift_id',
        'front_id',
        'employee_name',
        'concept',
        'base_amount',
        'adjustment_amount',
        'final_amount',
        'status',
        'calculated_on',
        'source_reference',
        'adjustment_notes',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:2',
            'adjustment_amount' => 'decimal:2',
            'final_amount' => 'decimal:2',
            'calculated_on' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $payment): void {
            if (filled($payment->shift_id)) {
                $shift = $payment->shift()->with('productions')->first();

                if ($shift) {
                    $payment->front_id = $payment->front_id ?: $shift->front_id;

                    if ((float) ($payment->base_amount ?? 0) <= 0) {
                        $calculation = app(OperationalPayrollCalculator::class)->calculate($shift);
                        $payment->base_amount = $calculation['base_amount'];
                        $payment->concept = $payment->concept ?: $calculation['concept'];
                        $payment->source_reference = $payment->source_reference ?: "Turno {$shift->shift_code} | {$calculation['context']}";
                    }
                }
            }

            $baseAmount = (float) ($payment->base_amount ?? 0);
            $adjustmentAmount = (float) ($payment->adjustment_amount ?? 0);
            $payment->final_amount = round($baseAmount + $adjustmentAmount, 2);
            $payment->calculated_on ??= now()->toDateString();

            if ($payment->status === 'approved' && filled($payment->approved_by) && blank($payment->approved_at)) {
                $payment->approved_at = now();
            }

            if ($payment->status !== 'approved') {
                $payment->approved_at = null;
            }
        });
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function recalculateFromShift(): void
    {
        if (blank($this->shift_id)) {
            return;
        }

        $shift = $this->shift()->with('productions')->first();

        if (! $shift) {
            return;
        }

        $calculation = app(OperationalPayrollCalculator::class)->calculate($shift);

        $this->fill([
            'front_id' => $shift->front_id,
            'base_amount' => $calculation['base_amount'],
            'concept' => $calculation['concept'],
            'source_reference' => "Turno {$shift->shift_code} | {$calculation['context']}",
            'calculated_on' => now()->toDateString(),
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
