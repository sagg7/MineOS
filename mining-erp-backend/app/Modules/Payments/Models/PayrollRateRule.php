<?php

namespace App\Modules\Payments\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollRateRule extends Model
{
    protected $fillable = [
        'front_id',
        'crew_code',
        'metric_type',
        'unit',
        'rate',
        'crew_bonus',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'crew_bonus' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
