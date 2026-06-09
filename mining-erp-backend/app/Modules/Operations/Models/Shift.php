<?php

namespace App\Modules\Operations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Shift extends Model
{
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
     * @return HasOne<ShiftValidation, $this>
     */
    public function validation(): HasOne
    {
        return $this->hasOne(ShiftValidation::class);
    }
}
