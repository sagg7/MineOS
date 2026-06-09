<?php

namespace App\Modules\Topography\Models;

use App\Models\User;
use App\Modules\Operations\Models\Shift;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TopographyConciliation extends Model
{
    protected $fillable = [
        'shift_id',
        'front_id',
        'measured_on',
        'measured_volume',
        'reported_volume',
        'difference_volume',
        'status',
        'survey_reference',
        'difference_reason',
        'evidence_notes',
        'responsible_name',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'measured_on' => 'date',
            'measured_volume' => 'decimal:2',
            'reported_volume' => 'decimal:2',
            'difference_volume' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $conciliation): void {
            $measuredVolume = (float) ($conciliation->measured_volume ?? 0);
            $reportedVolume = (float) ($conciliation->reported_volume ?? 0);

            $conciliation->difference_volume = round($measuredVolume - $reportedVolume, 2);
        });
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
