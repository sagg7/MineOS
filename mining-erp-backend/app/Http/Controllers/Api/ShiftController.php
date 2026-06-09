<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\InteractsWithShiftRevisionConflicts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Operations\StoreShiftEvidenceRequest;
use App\Http\Requests\Operations\StoreShiftIncidentRequest;
use App\Http\Requests\Operations\StoreShiftProductionRequest;
use App\Http\Requests\Operations\StoreShiftRequest;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftEvidence;
use App\Modules\Operations\Models\ShiftIncident;
use App\Modules\Operations\Models\ShiftProduction;
use App\Shared\Application\EnsureShiftRevisionMatches;
use App\Shared\Application\OperationalEventRecorder;
use App\Shared\Application\ShiftSyncConflict;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ShiftController extends Controller
{
    use InteractsWithShiftRevisionConflicts;

    public function __construct(
        private readonly EnsureShiftRevisionMatches $ensureShiftRevisionMatches,
        private readonly OperationalEventRecorder $eventRecorder,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Shift::query()
            ->with(['incidents', 'evidences', 'productions', 'validation.reviewer'])
            ->latest('id');

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        return response()->json([
            'data' => $query
                ->get()
                ->map(fn (Shift $shift) => $this->mapShift($shift))
                ->all(),
        ]);
    }

    public function store(StoreShiftRequest $request): JsonResponse
    {
        $shift = Shift::query()->create([
            ...$request->validated(),
            'status' => 'open',
            'created_by' => $request->user()?->id,
        ]);
        $shift->load(['incidents', 'evidences', 'productions', 'validation.reviewer']);

        $context = [
            'shift_id' => $shift->id,
            'created_by' => $request->user()?->id,
            'front_id' => $shift->front_id,
        ];
        logger()->info('operations.shift_created', $context);
        $this->eventRecorder->record('operations.shift_created', $context);

        return response()->json([
            'data' => $this->mapShift($shift),
        ], 201);
    }

    public function show(Shift $shift): JsonResponse
    {
        $shift->load(['incidents', 'evidences', 'productions', 'validation.reviewer']);

        return response()->json([
            'data' => $this->mapShift($shift),
        ]);
    }

    public function storeIncident(StoreShiftIncidentRequest $request, Shift $shift): JsonResponse
    {
        try {
            $this->ensureShiftRevisionMatches->handle(
                shift: $shift,
                clientRevision: $request->string('client_revision')->toString() ?: null,
            );
        } catch (ShiftSyncConflict $conflict) {
            return $this->shiftConflictResponse($conflict, 'incident');
        }

        if ($shift->status !== 'open') {
            return response()->json([
                'message' => Lang::get('api.shift.incidents_open_only'),
            ], 422);
        }

        $incident = $shift->incidents()->create([
            ...$request->validated(),
            'is_sensitive' => (bool) $request->boolean('is_sensitive'),
            'created_by' => $request->user()?->id,
        ]);

        $context = [
            'shift_id' => $shift->id,
            'incident_id' => $incident->id,
            'created_by' => $request->user()?->id,
        ];
        logger()->info('operations.shift_incident_created', $context);
        $this->eventRecorder->record('operations.shift_incident_created', $context);

        $shift->load(['incidents', 'evidences', 'productions', 'validation.reviewer']);

        return response()->json([
            'data' => $this->mapShift($shift),
        ], 201);
    }

    public function close(Request $request, Shift $shift): JsonResponse
    {
        try {
            $this->ensureShiftRevisionMatches->handle(
                shift: $shift,
                clientRevision: $request->string('client_revision')->toString() ?: null,
            );
        } catch (ShiftSyncConflict $conflict) {
            return $this->shiftConflictResponse($conflict, 'close');
        }

        if ($shift->status === 'closed') {
            return response()->json([
                'message' => Lang::get('api.shift.already_closed'),
            ], 422);
        }

        $shift->forceFill([
            'status' => 'closed',
            'closed_by' => $request->user()?->id,
            'closed_at' => now()->toIso8601String(),
        ])->save();

        $context = [
            'shift_id' => $shift->id,
            'closed_by' => $request->user()?->id,
        ];
        logger()->info('operations.shift_closed', $context);
        $this->eventRecorder->record('operations.shift_closed', $context);

        $shift->load(['incidents', 'evidences', 'productions', 'validation.reviewer']);

        return response()->json([
            'data' => $this->mapShift($shift),
        ]);
    }

    public function storeEvidence(StoreShiftEvidenceRequest $request, Shift $shift): JsonResponse
    {
        try {
            $this->ensureShiftRevisionMatches->handle(
                shift: $shift,
                clientRevision: $request->string('client_revision')->toString() ?: null,
            );
        } catch (ShiftSyncConflict $conflict) {
            return $this->shiftConflictResponse($conflict, 'evidence');
        }

        $incidentId = $request->has('shift_incident_id')
            ? $request->integer('shift_incident_id')
            : null;

        if ($incidentId !== null && ! $shift->incidents()->whereKey($incidentId)->exists()) {
            return response()->json([
                'message' => Lang::get('api.shift.evidence_same_shift'),
            ], 422);
        }

        $file = $request->file('file');
        $storedPath = $file->store("shift-evidences/{$shift->id}");

        $shift->evidences()->create([
            'shift_incident_id' => $incidentId,
            'file_name' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize(),
            'uploaded_by' => $request->user()?->id,
        ]);

        $context = [
            'shift_id' => $shift->id,
            'shift_incident_id' => $incidentId,
            'uploaded_by' => $request->user()?->id,
            'stored_path' => $storedPath,
        ];
        logger()->info('operations.shift_evidence_uploaded', $context);
        $this->eventRecorder->record('operations.shift_evidence_uploaded', $context);

        $shift->load(['incidents', 'evidences', 'productions', 'validation.reviewer']);

        return response()->json([
            'data' => $this->mapShift($shift),
        ], 201);
    }

    public function downloadEvidence(Shift $shift, ShiftEvidence $evidence): StreamedResponse
    {
        $this->ensureEvidenceBelongsToShift($shift, $evidence);

        abort_unless(Storage::exists($evidence->stored_path), 404);

        return Storage::download(
            $evidence->stored_path,
            $evidence->file_name,
            [
                'Content-Type' => $evidence->mime_type ?? 'application/octet-stream',
            ],
        );
    }

    public function relinkEvidence(Request $request, Shift $shift, ShiftEvidence $evidence): JsonResponse
    {
        $this->ensureEvidenceBelongsToShift($shift, $evidence);

        $validated = $request->validate([
            'shift_incident_id' => ['nullable', 'integer', 'exists:shift_incidents,id'],
        ]);

        $incidentId = $validated['shift_incident_id'] ?? null;
        if ($incidentId !== null && ! $shift->incidents()->whereKey($incidentId)->exists()) {
            return response()->json([
                'message' => Lang::get('api.shift.evidence_same_shift'),
            ], 422);
        }

        $evidence->forceFill([
            'shift_incident_id' => $incidentId,
        ])->save();

        $context = [
            'shift_id' => $shift->id,
            'evidence_id' => $evidence->id,
            'shift_incident_id' => $incidentId,
            'updated_by' => $request->user()?->id,
        ];
        logger()->info('operations.shift_evidence_relinked', $context);
        $this->eventRecorder->record('operations.shift_evidence_relinked', $context);

        $shift->load(['incidents', 'evidences', 'productions', 'validation.reviewer']);

        return response()->json([
            'data' => $this->mapShift($shift),
        ]);
    }

    public function storeProduction(StoreShiftProductionRequest $request, Shift $shift): JsonResponse
    {
        try {
            $this->ensureShiftRevisionMatches->handle(
                shift: $shift,
                clientRevision: $request->string('client_revision')->toString() ?: null,
            );
        } catch (ShiftSyncConflict $conflict) {
            return $this->shiftConflictResponse($conflict, 'production');
        }

        if ($shift->status !== 'open') {
            return response()->json([
                'message' => Lang::get('api.shift.production_open_only'),
            ], 422);
        }

        $production = $shift->productions()->create([
            ...$request->validated(),
            'created_by' => $request->user()?->id,
        ]);

        $context = [
            'shift_id' => $shift->id,
            'production_id' => $production->id,
            'created_by' => $request->user()?->id,
            'metric_type' => $production->metric_type,
            'quantity' => $production->quantity,
            'unit' => $production->unit,
        ];
        logger()->info('operations.shift_production_created', $context);
        $this->eventRecorder->record('operations.shift_production_created', $context);

        $shift->load(['incidents', 'evidences', 'productions', 'validation.reviewer']);

        return response()->json([
            'data' => $this->mapShift($shift),
        ], 201);
    }

    /**
     * @return array<string, int|string|null|array<int, array<string, int|string|bool|null>>>
     */
    private function mapShift(Shift $shift): array
    {
        return [
            'id' => $shift->id,
            'shift_code' => $shift->shift_code,
            'front_id' => $shift->front_id,
            'crew_name' => $shift->crew_name,
            'supervisor_name' => $shift->supervisor_name,
            'notes' => $shift->notes,
            'status' => $shift->status,
            'created_at' => $shift->created_at?->toIso8601String(),
            'operational_date' => $shift->created_at?->toDateString(),
            'created_by' => $shift->created_by,
            'closed_by' => $shift->closed_by,
            'closed_at' => $shift->closed_at,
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
                    'download_url' => "/api/v1/shifts/{$shift->id}/evidences/{$evidence->id}/download",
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

    private function ensureEvidenceBelongsToShift(Shift $shift, ShiftEvidence $evidence): void
    {
        abort_if($evidence->shift_id !== $shift->id, 404);
    }
}
