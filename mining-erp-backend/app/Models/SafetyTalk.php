<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SafetyTalk extends Model
{
    protected static function booted(): void
    {
        static::saving(function (self $talk): void {
            if (blank($talk->evidence_path)) {
                $talk->evidence_mime_type = null;
                $talk->evidence_size_bytes = null;

                return;
            }

            if (! Storage::disk('public')->exists($talk->evidence_path)) {
                return;
            }

            $talk->evidence_mime_type = Storage::disk('public')->mimeType($talk->evidence_path);
            $talk->evidence_size_bytes = Storage::disk('public')->size($talk->evidence_path);
        });
    }

    protected $fillable = [
        'talk_date',
        'topic',
        'summary',
        'evidence_path',
        'evidence_mime_type',
        'evidence_size_bytes',
        'front_responsible_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'talk_date' => 'date',
            'evidence_size_bytes' => 'integer',
        ];
    }

    public function frontResponsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'front_responsible_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
