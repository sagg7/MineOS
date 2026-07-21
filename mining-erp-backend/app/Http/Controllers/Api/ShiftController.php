<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\InteractsWithShiftRevisionConflicts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Operations\StoreShiftBlastingReportRequest;
use App\Http\Requests\Operations\StoreShiftEvidenceRequest;
use App\Http\Requests\Operations\StoreShiftHaulageRecordRequest;
use App\Http\Requests\Operations\StoreShiftIncidentRequest;
use App\Http\Requests\Operations\StoreShiftProductionRequest;
use App\Http\Requests\Operations\StoreShiftRequest;
use App\Modules\Operations\Models\AdvanceMeasurement;
use App\Modules\Operations\Models\HaulageRecord;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftEvidence;
use App\Modules\Operations\Models\ShiftIncident;
use App\Modules\Operations\Models\ShiftProduction;
use App\Modules\Operations\Models\ShiftSegment;
use App\Modules\Operations\Models\ShiftBlastingReport;
use App\Shared\Application\CreateOperationalShift;
use App\Shared\Application\EnsureShiftRevisionMatches;
use App\Shared\Application\OperationalEventRecorder;
use App\Shared\Application\ShiftSyncConflict;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ShiftController extends Controller
{
    use InteractsWithShiftRevisionConflicts;

    public function __construct(
        private readonly CreateOperationalShift $createOperationalShift,
        private readonly EnsureShiftRevisionMatches $ensureShiftRevisionMatches,
        private readonly OperationalEventRecorder $eventRecorder,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Shift::query()
            ->with(['segments', 'capturedMeasurements', 'incidents', 'evidences', 'productions', 'blastingReport', 'haulageRecords.lines', 'validation.reviewer'])
            ->latest('id');

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        return response()->json([
            'data' => $query
                ->get()
                ->map(fn (Shift $shift) => self::mapShiftPayload($shift))
                ->all(),
        ]);
    }

    public function store(StoreShiftRequest $request): JsonResponse
    {
        $payload = $request->validated();
        unset($payload['shift_code']);

        $shift = $this->createOperationalShift->handle(
            payload: $payload,
            userId: $request->user()?->id,
        );

        $context = [
            'shift_id' => $shift->id,
            'created_by' => $request->user()?->id,
            'front_id' => $shift->front_id,
        ];
        logger()->info('operations.shift_created', $context);
        $this->eventRecorder->record('operations.shift_created', $context);

        return response()->json([
            'data' => self::mapShiftPayload($shift),
        ], 201);
    }

    public function show(Shift $shift): JsonResponse
    {
        $shift->load(['segments', 'capturedMeasurements', 'incidents', 'evidences', 'productions', 'blastingReport', 'haulageRecords.lines', 'validation.reviewer']);

        return response()->json([
            'data' => self::mapShiftPayload($shift),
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

        $shift->load(['segments', 'capturedMeasurements', 'incidents', 'evidences', 'productions', 'blastingReport', 'haulageRecords.lines', 'validation.reviewer']);

        return response()->json([
            'data' => self::mapShiftPayload($shift),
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

        $openSegments = $shift->segments()
            ->whereNull('ended_at')
            ->count();

        if ($openSegments > 0) {
            return response()->json([
                'message' => Lang::get('api.shift.close_requires_closed_segments'),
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

        $shift->load(['segments', 'capturedMeasurements', 'incidents', 'evidences', 'productions', 'blastingReport', 'haulageRecords.lines', 'validation.reviewer']);

        return response()->json([
            'data' => self::mapShiftPayload($shift),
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

        $shift->load(['segments', 'capturedMeasurements', 'incidents', 'evidences', 'productions', 'blastingReport', 'haulageRecords.lines', 'validation.reviewer']);

        return response()->json([
            'data' => self::mapShiftPayload($shift),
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

        $shift->load(['segments', 'capturedMeasurements', 'incidents', 'evidences', 'productions', 'blastingReport', 'haulageRecords.lines', 'validation.reviewer']);

        return response()->json([
            'data' => self::mapShiftPayload($shift),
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

        $shift->load(['segments', 'capturedMeasurements', 'incidents', 'evidences', 'productions', 'blastingReport', 'haulageRecords.lines', 'validation.reviewer']);

        return response()->json([
            'data' => self::mapShiftPayload($shift),
        ], 201);
    }

    public function storeBlastingReport(StoreShiftBlastingReportRequest $request, Shift $shift): JsonResponse
    {
        try {
            $this->ensureShiftRevisionMatches->handle(
                shift: $shift,
                clientRevision: $request->string('client_revision')->toString() ?: null,
            );
        } catch (ShiftSyncConflict $conflict) {
            return $this->shiftConflictResponse($conflict, 'blasting');
        }

        if ($shift->status !== 'open') {
            return response()->json([
                'message' => Lang::get('api.shift.blasting_open_only'),
            ], 422);
        }

        $payload = $request->validated();
        unset($payload['client_revision']);

        $photo = $request->file('photo');

        $report = $shift->blastingReport()->updateOrCreate(
            ['shift_id' => $shift->id],
            [
                ...$payload,
                'photo_path' => $photo?->store("shift-blasting/{$shift->id}"),
                'photo_name' => $photo?->getClientOriginalName(),
                'photo_mime_type' => $photo?->getClientMimeType(),
                'photo_size_bytes' => $photo?->getSize(),
                'recorded_by' => $request->user()?->id,
            ],
        );

        $context = [
            'shift_id' => $shift->id,
            'blasting_report_id' => $report->id,
            'recorded_by' => $request->user()?->id,
        ];
        logger()->info('operations.shift_blasting_report_recorded', $context);
        $this->eventRecorder->record('operations.shift_blasting_report_recorded', $context);

        $shift->load(['segments', 'capturedMeasurements', 'incidents', 'evidences', 'productions', 'blastingReport', 'haulageRecords.lines', 'validation.reviewer']);

        return response()->json([
            'data' => self::mapShiftPayload($shift),
        ], 201);
    }

    public function closeSegment(Request $request, Shift $shift, ShiftSegment $segment): JsonResponse
    {
        if ($segment->shift_id !== $shift->id) {
            abort(404);
        }

        try {
            $this->ensureShiftRevisionMatches->handle(
                shift: $shift,
                clientRevision: $request->string('client_revision')->toString() ?: null,
            );
        } catch (ShiftSyncConflict $conflict) {
            return $this->shiftConflictResponse($conflict, 'segment_close');
        }

        if ($shift->status !== 'open') {
            return response()->json([
                'message' => Lang::get('api.shift.segment_close_open_only'),
            ], 422);
        }

        if ($segment->ended_at === null) {
            $segment->forceFill([
                'ended_at' => now(),
            ])->save();
        }

        $context = [
            'shift_id' => $shift->id,
            'segment_id' => $segment->id,
            'closed_by' => $request->user()?->id,
        ];
        logger()->info('operations.shift_segment_closed', $context);
        $this->eventRecorder->record('operations.shift_segment_closed', $context);

        $shift->load(['segments', 'capturedMeasurements', 'incidents', 'evidences', 'productions', 'blastingReport', 'haulageRecords.lines', 'validation.reviewer']);

        return response()->json([
            'data' => self::mapShiftPayload($shift),
        ]);
    }

    public function storeHaulageRecord(StoreShiftHaulageRecordRequest $request, Shift $shift): JsonResponse
    {
        try {
            $this->ensureShiftRevisionMatches->handle(
                shift: $shift,
                clientRevision: $request->string('client_revision')->toString() ?: null,
            );
        } catch (ShiftSyncConflict $conflict) {
            return $this->shiftConflictResponse($conflict, 'haulage');
        }

        if ($shift->status !== 'open') {
            return response()->json([
                'message' => Lang::get('api.shift.haulage_open_only'),
            ], 422);
        }

        $payload = $request->validated();
        /** @var array<int, array<string, mixed>> $lines */
        $lines = $payload['lines'];
        unset($payload['lines'], $payload['client_revision']);

        $record = $shift->haulageRecords()->create([
            ...$payload,
            'recorded_by' => $request->user()?->id,
        ]);

        $record->lines()->createMany($lines);

        $context = [
            'shift_id' => $shift->id,
            'haulage_record_id' => $record->id,
            'equipment_type' => $record->equipment_type,
            'recorded_by' => $request->user()?->id,
        ];
        logger()->info('operations.shift_haulage_recorded', $context);
        $this->eventRecorder->record('operations.shift_haulage_recorded', $context);

        $shift->load(['segments', 'capturedMeasurements', 'incidents', 'evidences', 'productions', 'blastingReport', 'haulageRecords.lines', 'validation.reviewer']);

        return response()->json([
            'data' => self::mapShiftPayload($shift),
        ], 201);
    }

    /**
     * @return array<string, int|string|null|array<int, array<string, int|string|bool|null>>>
     */
    public static function mapShiftPayload(Shift $shift): array
    {
        /** @var Collection<int, ShiftSegment> $segments */
        $segments = $shift->relationLoaded('segments')
            ? $shift->segments
            : collect();

        if ($segments->isEmpty() && filled($shift->front_id) && filled($shift->crew_name)) {
            $segments = collect([
                new ShiftSegment([
                    'shift_id' => $shift->id,
                    'sequence' => 1,
                    'front_id' => $shift->front_id,
                    'crew_code' => $shift->crew_name,
                    'started_at' => $shift->created_at,
                ]),
            ]);
        }

        /** @var Collection<int, AdvanceMeasurement> $measurements */
        $measurements = $shift->relationLoaded('capturedMeasurements')
            ? $shift->capturedMeasurements
            : collect();

        /** @var ShiftBlastingReport|null $blastingReport */
        $blastingReport = $shift->relationLoaded('blastingReport')
            ? $shift->blastingReport
            : null;

        /** @var Collection<int, HaulageRecord> $haulageRecords */
        $haulageRecords = $shift->relationLoaded('haulageRecords')
            ? $shift->haulageRecords
            : collect();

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
            'segments' => $segments
                ->map(fn (ShiftSegment $segment): array => [
                    'id' => $segment->id,
                    'sequence' => $segment->sequence,
                    'front_id' => $segment->front_id,
                    'crew_code' => $segment->crew_code,
                    'notes' => $segment->notes,
                    'started_at' => $segment->started_at?->toIso8601String(),
                    'ended_at' => $segment->ended_at?->toIso8601String(),
                ])->values()->all(),
            'captured_measurements' => $measurements
                ->map(fn (AdvanceMeasurement $measurement): array => [
                    'id' => $measurement->id,
                    'shift_id' => $measurement->shift_id,
                    'front_id' => $measurement->front_id,
                    'crew_code' => $measurement->crew_code,
                    'measured_at' => $measurement->measured_at?->toIso8601String(),
                    'advance_meters' => (float) $measurement->advance_meters,
                    'measured_volume' => (float) $measurement->measured_volume,
                    'comments' => $measurement->comments,
                ])->values()->all(),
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
            'blasting_report' => $blastingReport
                ? [
                    'id' => $blastingReport->id,
                    'blast_hole_count' => $blastingReport->blast_hole_count,
                    'blast_hole_type' => $blastingReport->blast_hole_type,
                    'loaded_hole_count' => $blastingReport->loaded_hole_count,
                    'fired' => $blastingReport->fired,
                    'notes' => $blastingReport->notes,
                    'photo_name' => $blastingReport->photo_name,
                    'photo_mime_type' => $blastingReport->photo_mime_type,
                    'photo_size_bytes' => $blastingReport->photo_size_bytes,
                    'recorded_by' => $blastingReport->recorded_by,
                    'created_at' => $blastingReport->created_at?->toIso8601String(),
                ]
                : null,
            'haulage_records' => $haulageRecords
                ->map(fn (HaulageRecord $record): array => [
                    'id' => $record->id,
                    'equipment_type' => $record->equipment_type,
                    'operator_name' => $record->operator_name,
                    'front_id' => $record->front_id,
                    'bucket_count' => $record->bucket_count,
                    'trip_count' => $record->trip_count,
                    'notes' => $record->notes,
                    'created_at' => $record->created_at?->toIso8601String(),
                    'lines' => $record->relationLoaded('lines')
                        ? $record->lines
                            ->map(fn ($line): array => [
                                'id' => $line->id,
                                'origin_type' => $line->origin_type,
                                'origin_reference' => $line->origin_reference,
                                'destination_type' => $line->destination_type,
                                'destination_reference' => $line->destination_reference,
                                'trip_count' => $line->trip_count,
                                'bucket_count' => $line->bucket_count,
                            ])->values()->all()
                        : [],
                ])->values()->all(),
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
