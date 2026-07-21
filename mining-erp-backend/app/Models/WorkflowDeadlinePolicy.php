<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowDeadlinePolicy extends Model
{
    protected $fillable = [
        'policy_key',
        'label',
        'is_active',
        'hour_threshold',
        'reminder_after_hours',
        'channel',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'hour_threshold' => 'integer',
            'reminder_after_hours' => 'integer',
            'settings' => 'array',
        ];
    }
}
