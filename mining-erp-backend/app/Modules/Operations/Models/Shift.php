<?php

namespace App\Modules\Operations\Models;

use App\Models\User;
use App\Modules\Topography\Models\TopographyConciliation;
use App\Shared\Application\GenerateShiftCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Shift extends Model
{
    protected static function booted(): void
    {
        static::creating(function (self $shift): void {
            if (blank($shift->shift_code)) {
                $shift->shift_code = app(GenerateShiftCode::class)->handle();
            }
        });
    }

    protected $fillable = [
        'shift_code',
        'front_id',
        'crew_name',
        'supervisor_name',
        'notes',
        'status',
        'created_by',
        'closed_by',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * @return HasMany<ShiftIncident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(ShiftIncident::class);
    }

    /**
     * @return HasMany<ShiftEvidence, $this>
     */
    public function evidences(): HasMany
    {
        return $this->hasMany(ShiftEvidence::class);
    }

    /**
     * @return HasMany<ShiftProduction, $this>
     */
    public function productions(): HasMany
    {
        return $this->hasMany(ShiftProduction::class);
    }

    /**
     * @return HasMany<ShiftSegment, $this>
     */
    public function segments(): HasMany
    {
        return $this->hasMany(ShiftSegment::class)->orderBy('sequence');
    }

    /**
     * @return HasMany<AdvanceMeasurement, $this>
     */
    public function advanceMeasurements(): HasMany
    {
        return $this->hasMany(AdvanceMeasurement::class);
    }

    /**
     * @return HasMany<AdvanceMeasurement, $this>
     */
    public function capturedMeasurements(): HasMany
    {
        return $this->hasMany(AdvanceMeasurement::class, 'captured_for_shift_id');
    }

    /**
     * @return HasOne<ShiftBlastingReport, $this>
     */
    public function blastingReport(): HasOne
    {
        return $this->hasOne(ShiftBlastingReport::class);
    }

    /**
     * @return HasMany<HaulageRecord, $this>
     */
    public function haulageRecords(): HasMany
    {
        return $this->hasMany(HaulageRecord::class);
    }

    /**
     * @return BelongsToMany<TopographyConciliation, $this>
     */
    public function topographyConciliations(): BelongsToMany
    {
        return $this->belongsToMany(TopographyConciliation::class, 'topography_conciliation_shift')
            ->withTimestamps();
    }

    /**
     * @return HasOne<ShiftValidation, $this>
     */
    public function validation(): HasOne
    {
        return $this->hasOne(ShiftValidation::class);
    }
}
