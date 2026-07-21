<?php

namespace App\Modules\Operations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HaulageLine extends Model
{
    protected $fillable = [
        'haulage_record_id',
        'origin_type',
        'origin_reference',
        'destination_type',
        'destination_reference',
        'trip_count',
        'bucket_count',
    ];

    public function haulageRecord(): BelongsTo
    {
        return $this->belongsTo(HaulageRecord::class);
    }
}
