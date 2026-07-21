<?php

namespace App\Modules\Payments\Models;

use App\Models\User;
use App\Modules\Operations\Models\Shift;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PayrollRunLine extends Model
{
    protected $fillable = [
        'payroll_run_id',
        'operational_payment_id',
        'shift_id',
        'employee_id',
        'employee_name',
        'base_amount',
        'bonus_amount',
        'adjustment_amount',
        'final_amount',
        'calculation_context',
    ];

    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:2',
            'bonus_amount' => 'decimal:2',
            'adjustment_amount' => 'decimal:2',
            'final_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $line): void {
            $line->final_amount = round(
                (float) ($line->base_amount ?? 0)
                + (float) ($line->bonus_amount ?? 0)
                + (float) ($line->adjustment_amount ?? 0),
                2,
            );
        });
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    public function operationalPayment(): BelongsTo
    {
        return $this->belongsTo(OperationalPayment::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function bonuses(): HasMany
    {
        return $this->hasMany(PayrollBonus::class);
    }

    public function acknowledgement(): HasOne
    {
        return $this->hasOne(PayrollAcknowledgement::class);
    }

    public function recalculateTotals(): void
    {
        $this->bonus_amount = round((float) $this->bonuses()->sum('amount'), 2);
        $this->save();
    }
}
