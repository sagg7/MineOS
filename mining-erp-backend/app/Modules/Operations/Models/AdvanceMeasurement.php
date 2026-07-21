<?php

namespace App\Modules\Operations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdvanceMeasurement extends Model
{
    protected $fillable = [
        'shift_id',
        'captured_for_shift_id',
        'front_id',
        'crew_code',
        'measured_at',
        'advance_meters',
        'measured_volume',
        'comments',
        'photo_path',
        'photo_name',
        'photo_mime_type',
        'photo_size_bytes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'measured_at' => 'datetime',
            'advance_meters' => 'decimal:2',
            'measured_volume' => 'decimal:2',
            'photo_size_bytes' => 'integer',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function capturedForShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'captured_for_shift_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
