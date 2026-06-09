<?php

namespace App\Modules\Operations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftEvidence extends Model
{
    protected $table = 'shift_evidences';

    protected $touches = ['shift'];

    protected $fillable = [
        'shift_id',
        'shift_incident_id',
        'file_name',
        'stored_path',
        'mime_type',
        'size_bytes',
        'uploaded_by',
    ];

    /**
     * @return BelongsTo<Shift, $this>
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /**
     * @return BelongsTo<ShiftIncident, $this>
     */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(ShiftIncident::class, 'shift_incident_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
