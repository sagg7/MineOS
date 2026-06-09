<?php

namespace App\Shared\Application;

use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftValidation;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;

final class ReviewShiftValidation
{
    public function handle(Shift $shift, string $decision, ?string $notes, ?User $reviewer): ShiftValidation
    {
        $shift->loadCount(['incidents', 'evidences', 'productions']);

        if ($decision === 'approved' && $shift->status !== 'closed') {
            throw ValidationException::withMessages([
                'decision' => Lang::get('api.validation.approve_closed_only'),
            ]);
        }

        if ($decision === 'approved' && $shift->productions_count === 0) {
            throw ValidationException::withMessages([
                'decision' => Lang::get('api.validation.approve_requires_production'),
            ]);
        }

        if ($decision === 'approved' && $shift->evidences_count < $shift->incidents_count) {
            throw ValidationException::withMessages([
                'decision' => Lang::get('api.validation.approve_requires_evidence'),
            ]);
        }

        $validation = ShiftValidation::query()->updateOrCreate(
            ['shift_id' => $shift->id],
            [
                'decision' => $decision,
                'notes' => $notes ?: null,
                'reviewed_by' => $decision === 'pending' ? null : $reviewer?->id,
                'reviewed_at' => $decision === 'pending' ? null : now(),
            ],
        );

        $validation->load('reviewer');

        return $validation;
    }
}
