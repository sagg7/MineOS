<?php

namespace App\Modules\Payments\Models;

use App\Models\User;
use App\Modules\Payments\Support\PayrollPeriodWindow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollPeriod extends Model
{
    protected static function booted(): void
    {
        static::saving(function (self $period): void {
            if (($period->period_type ?? 'custom') === 'weekly') {
                $period->is_custom_range = false;

                if (filled($period->starts_on)) {
                    $weekStartsOn = $period->week_starts_on;

                    if ($weekStartsOn === null) {
                        $weekStartsOn = $period->starts_on->dayOfWeek;
                    }

                    [$startsOn, $endsOn] = PayrollPeriodWindow::fromReferenceDate(
                        referenceDate: $period->starts_on,
                        weekStartsOn: (int) $weekStartsOn,
                    );

                    $period->week_starts_on = (int) $weekStartsOn;
                    $period->starts_on = $startsOn;
                    $period->ends_on = $endsOn;
                }

                return;
            }

            $period->period_type = 'custom';
            $period->week_starts_on = null;
            $period->is_custom_range = true;
        });
    }

    protected $fillable = [
        'name',
        'period_type',
        'week_starts_on',
        'starts_on',
        'ends_on',
        'is_custom_range',
        'project_code',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'week_starts_on' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_custom_range' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(PayrollRun::class);
    }
}
