<?php

namespace App\Modules\Operations\Models;

use Illuminate\Database\Eloquent\Model;

class ShiftIncidentCategory extends Model
{
    protected $fillable = [
        'code',
        'label',
        'is_sensitive_default',
    ];

    protected function casts(): array
    {
        return [
            'is_sensitive_default' => 'boolean',
        ];
    }
}
