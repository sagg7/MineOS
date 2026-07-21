<?php

namespace App\Modules\Topography\Models;

use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftProduction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TopographyConciliation extends Model
{
    protected $fillable = [
        'shift_id',
        'front_id',
        'measured_at',
        'measured_on',
        'measured_volume',
        'reported_volume',
        'difference_volume',
        'status',
        'survey_reference',
        'difference_reason',
        'evidence_path',
        'evidence_notes',
        'responsible_name',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'measured_at' => 'datetime',
            'measured_on' => 'date',
            'measured_volume' => 'decimal:2',
            'reported_volume' => 'decimal:2',
            'difference_volume' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $conciliation): void {
            if ($conciliation->measured_at) {
                $conciliation->measured_on = $conciliation->measured_at->toDateString();
            }

            $measuredVolume = (float) ($conciliation->measured_volume ?? 0);
            $reportedVolume = (float) ($conciliation->reported_volume ?? 0);

            $conciliation->difference_volume = round($measuredVolume - $reportedVolume, 2);
        });
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function shifts(): BelongsToMany
    {
        return $this->belongsToMany(Shift::class, 'topography_conciliation_shift')
            ->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<int, string>
     */
    public static function availableShiftOptions(?string $frontId): array
    {
        if (blank($frontId)) {
            return [];
        }

        return Shift::query()
            ->where('front_id', $frontId)
            ->orderByDesc('id')
            ->get()
            ->mapWithKeys(fn (Shift $shift): array => [
                $shift->id => "{$shift->shift_code} · {$shift->crew_name} · {$shift->status}",
            ])
            ->all();
    }

    /**
     * @return list<int>
     */
    public static function recommendedShiftIdsForFront(?string $frontId, ?self $record = null): array
    {
        if (blank($frontId)) {
            return [];
        }

        $currentIds = $record?->shifts()->pluck('shifts.id')->map(fn ($id): int => (int) $id)->all() ?? [];

        return Shift::query()
            ->where('front_id', $frontId)
            ->where(function ($query) use ($record, $currentIds): void {
                $query->whereDoesntHave('topographyConciliations', function ($relation) use ($record): void {
                    if ($record) {
                        $relation->where('topography_conciliations.id', '!=', $record->id);
                    }
                });

                if ($currentIds !== []) {
                    $query->orWhereIn('id', $currentIds);
                }
            })
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public static function calculateReportedVolumeForShifts(array $shiftIds): float
    {
        $normalizedIds = self::normalizeShiftIds($shiftIds);

        if ($normalizedIds === []) {
            return 0;
        }

        return round((float) ShiftProduction::query()
            ->whereIn('shift_id', $normalizedIds)
            ->where('metric_type', 'volume')
            ->sum('quantity'), 2);
    }

    public function syncRelatedShifts(array $shiftIds): void
    {
        $normalizedIds = self::normalizeShiftIds($shiftIds);

        if ($normalizedIds === [] && $this->shift_id !== null) {
            $normalizedIds = [(int) $this->shift_id];
        }

        $this->shift_id = $normalizedIds[0] ?? null;
        $this->save();
        $this->shifts()->sync($normalizedIds);
    }

    /**
     * @return list<int>
     */
    public static function normalizeShiftIds(array $shiftIds): array
    {
        return array_values(array_unique(array_map(
            fn ($id): int => (int) $id,
            array_filter($shiftIds, fn ($id): bool => filled($id)),
        )));
    }
}
