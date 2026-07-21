<?php

namespace App\Modules\Payments\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollBonus extends Model
{
    protected $fillable = [
        'payroll_run_line_id',
        'title',
        'amount',
        'justification',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $bonus): void {
            $bonus->line?->recalculateTotals();
        });

        static::deleted(function (self $bonus): void {
            $bonus->line?->recalculateTotals();
        });
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(PayrollRunLine::class, 'payroll_run_line_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
