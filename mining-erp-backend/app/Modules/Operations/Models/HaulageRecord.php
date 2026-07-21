<?php

namespace App\Modules\Operations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HaulageRecord extends Model
{
    protected $fillable = [
        'shift_id',
        'equipment_type',
        'operator_name',
        'front_id',
        'bucket_count',
        'trip_count',
        'notes',
        'recorded_by',
    ];

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(HaulageLine::class);
    }
}
