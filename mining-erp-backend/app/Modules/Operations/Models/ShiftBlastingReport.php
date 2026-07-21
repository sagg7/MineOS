<?php

namespace App\Modules\Operations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class ShiftBlastingReport extends Model
{
    protected $fillable = [
        'shift_id',
        'blast_hole_count',
        'blast_hole_type',
        'loaded_hole_count',
        'fired',
        'notes',
        'photo_path',
        'photo_name',
        'photo_mime_type',
        'photo_size_bytes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'fired' => 'boolean',
            'photo_size_bytes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $report): void {
            $report->assertConsistentCounts();
        });
    }

    /**
     * Enforce the barrenación business rules on every write, regardless of the
     * entry surface (API, Filament, mobile sync, console). The backend — not the
     * form — is the source of truth for these invariants.
     */
    public function assertConsistentCounts(): void
    {
        $drilled = (int) ($this->blast_hole_count ?? 0);
        $loaded = (int) ($this->loaded_hole_count ?? 0);

        if ($loaded > $drilled) {
            throw ValidationException::withMessages([
                'loaded_hole_count' => __('api.shift.blasting_loaded_exceeds_drilled'),
            ]);
        }

        if ($this->fired && $loaded < 1) {
            throw ValidationException::withMessages([
                'fired' => __('api.shift.blasting_fired_requires_loaded'),
            ]);
        }
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
