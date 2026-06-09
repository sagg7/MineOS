<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftEvidence;
use App\Modules\Operations\Models\ShiftIncident;
use App\Modules\Operations\Models\ShiftProduction;
use App\Shared\Application\OperationalEventRecorder;
use App\Shared\Application\ShiftSyncConflict;
use Illuminate\Http\JsonResponse;

trait InteractsWithShiftRevisionConflicts
{
    protected function shiftConflictResponse(ShiftSyncConflict $conflict, string $operationType = 'unknown'): JsonResponse
    {
        $conflict->shift->load(['incidents', 'evidences', 'productions', 'validation.reviewer']);
        $context = [
            'operation_type' => $operationType,
            'shift_id' => $conflict->shift->id,
            'shift_code' => $conflict->shift->shift_code,
            'client_revision' => $conflict->clientRevision,
            'current_revision' => $conflict->currentRevision,
            'message' => $conflict->getMessage(),
        ];
        logger()->warning('operations.shift_sync_conflict', $context);
        app(OperationalEventRecorder::class)->record(
            'operations.shift_sync_conflict',
            $context,
            'WARNING',
            $conflict->getMessage(),
        );

        return response()->json([
            'message' => $conflict->getMessage(),
            'code' => 'shift_revision_conflict',
            'conflict' => [
                'shift_id' => $conflict->shift->id,
                'client_revision' => $conflict->clientRevision,
                'current_revision' => $conflict->currentRevision,
                'current_shift' => $this->mapShiftForConflict($conflict->shift),
            ],
        ], 409);
    }

    /**
     * @return array<string, int|string|null|array<int, array<string, int|string|bool|null>>>
     */
    private function mapShiftForConflict(Shift $shift): array
    {
        return [
            'id' => $shift->id,
            'shift_code' => $shift->shift_code,
            'front_id' => $shift->front_id,
            'crew_name' => $shift->crew_name,
            'supervisor_name' => $shift->supervisor_name,
            'notes' => $shift->notes,
            'status' => $shift->status,
            'created_by' => $shift->created_by,
            'closed_by' => $shift->closed_by,
            'closed_at' => $shift->closed_at?->toIso8601String(),
            'revision' => $shift->updated_at?->toIso8601String(),
            'incidents' => $shift->incidents
                ->map(fn (ShiftIncident $incident): array => [
                    'id' => $incident->id,
                    'category' => $incident->category,
                    'description' => $incident->description,
                    'is_sensitive' => $incident->is_sensitive,
                    'created_by' => $incident->created_by,
                ])->all(),
            'evidences' => $shift->evidences
                ->map(fn (ShiftEvidence $evidence): array => [
                    'id' => $evidence->id,
                    'shift_incident_id' => $evidence->shift_incident_id,
                    'file_name' => $evidence->file_name,
                    'stored_path' => $evidence->stored_path,
                    'mime_type' => $evidence->mime_type,
                    'size_bytes' => $evidence->size_bytes,
                    'uploaded_by' => $evidence->uploaded_by,
                    'uploaded_at' => $evidence->created_at?->toIso8601String(),
                ])->all(),
            'productions' => $shift->productions
                ->map(fn (ShiftProduction $production): array => [
                    'id' => $production->id,
                    'metric_type' => $production->metric_type,
                    'quantity' => (float) $production->quantity,
                    'unit' => $production->unit,
                    'notes' => $production->notes,
                    'created_by' => $production->created_by,
                ])->all(),
            'validation' => $shift->validation
                ? [
                    'id' => $shift->validation->id,
                    'decision' => $shift->validation->decision,
                    'notes' => $shift->validation->notes,
                    'reviewed_by' => $shift->validation->reviewed_by,
                    'reviewed_by_name' => $shift->validation->reviewer?->name,
                    'reviewed_at' => $shift->validation->reviewed_at?->toIso8601String(),
                ]
                : null,
        ];
    }
}
