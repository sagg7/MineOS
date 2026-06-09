<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\InteractsWithShiftRevisionConflicts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Operations\UpsertShiftValidationRequest;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftValidation;
use App\Shared\Application\EnsureShiftRevisionMatches;
use App\Shared\Application\OperationalEventRecorder;
use App\Shared\Application\ReviewShiftValidation;
use App\Shared\Application\ShiftSyncConflict;
use Illuminate\Http\JsonResponse;

final class ShiftValidationController extends Controller
{
    use InteractsWithShiftRevisionConflicts;

    public function __construct(
        private readonly EnsureShiftRevisionMatches $ensureShiftRevisionMatches,
        private readonly ReviewShiftValidation $reviewShiftValidation,
        private readonly OperationalEventRecorder $eventRecorder,
    ) {}

    public function show(Shift $shift): JsonResponse
    {
        $shift->load('validation.reviewer');

        return response()->json([
            'data' => $this->mapValidation($shift->validation),
        ]);
    }

    public function upsert(UpsertShiftValidationRequest $request, Shift $shift): JsonResponse
    {
        try {
            $this->ensureShiftRevisionMatches->handle(
                shift: $shift,
                clientRevision: $request->string('client_revision')->toString() ?: null,
            );
        } catch (ShiftSyncConflict $conflict) {
            return $this->shiftConflictResponse($conflict, 'validation');
        }

        $validation = $this->reviewShiftValidation->handle(
            shift: $shift,
            decision: $request->string('decision')->toString(),
            notes: $request->string('notes')->toString() ?: null,
            reviewer: $request->user(),
        );

        $validation->load('reviewer');

        $context = [
            'shift_id' => $shift->id,
            'validation_id' => $validation->id,
            'decision' => $validation->decision,
            'reviewed_by' => $validation->reviewed_by,
        ];
        logger()->info('operations.shift_validation_reviewed', $context);
        $this->eventRecorder->record('operations.shift_validation_reviewed', $context);

        return response()->json([
            'data' => $this->mapValidation($validation),
        ]);
    }

    /**
     * @return array<string, int|string|null>|null
     */
    private function mapValidation(?ShiftValidation $validation): ?array
    {
        if (! $validation) {
            return null;
        }

        return [
            'id' => $validation->id,
            'decision' => $validation->decision,
            'notes' => $validation->notes,
            'reviewed_by' => $validation->reviewed_by,
            'reviewed_by_name' => $validation->reviewer?->name,
            'reviewed_at' => $validation->reviewed_at?->toIso8601String(),
        ];
    }
}
