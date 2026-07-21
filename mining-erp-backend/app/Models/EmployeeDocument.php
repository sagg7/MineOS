<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class EmployeeDocument extends Model
{
    protected static function booted(): void
    {
        static::saving(function (self $document): void {
            if (blank($document->stored_path)) {
                $document->mime_type = null;
                $document->size_bytes = null;

                return;
            }

            if (! Storage::disk('public')->exists($document->stored_path)) {
                return;
            }

            $document->mime_type = Storage::disk('public')->mimeType($document->stored_path);
            $document->size_bytes = Storage::disk('public')->size($document->stored_path);
        });
    }

    protected $fillable = [
        'employee_id',
        'document_type',
        'title',
        'stored_path',
        'mime_type',
        'size_bytes',
        'documented_at',
        'notes',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'documented_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
