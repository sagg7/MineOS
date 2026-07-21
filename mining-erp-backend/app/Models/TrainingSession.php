<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class TrainingSession extends Model
{
    protected static function booted(): void
    {
        static::saving(function (self $session): void {
            if (blank($session->evidence_path)) {
                $session->evidence_mime_type = null;
                $session->evidence_size_bytes = null;

                return;
            }

            if (! Storage::disk('public')->exists($session->evidence_path)) {
                return;
            }

            $session->evidence_mime_type = Storage::disk('public')->mimeType($session->evidence_path);
            $session->evidence_size_bytes = Storage::disk('public')->size($session->evidence_path);
        });
    }

    protected $fillable = [
        'training_type',
        'title',
        'started_at',
        'ended_at',
        'is_onboarding',
        'notes',
        'evidence_path',
        'evidence_mime_type',
        'evidence_size_bytes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'is_onboarding' => 'boolean',
            'evidence_size_bytes' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'training_attendance')
            ->withPivot(['status', 'recorded_at'])
            ->withTimestamps();
    }
}
