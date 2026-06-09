<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operations\StoreShiftEvidenceRequest;
use App\Http\Requests\Operations\StoreShiftIncidentRequest;
use App\Http\Requests\Operations\StoreShiftProductionRequest;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftEvidence;
use App\Shared\Application\OperationalEventRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ShiftCaptureController extends Controller
{
    public function __construct(
        private readonly OperationalEventRecorder $eventRecorder,
    ) {}

    public function storeProduction(StoreShiftProductionRequest $request, Shift $shift): RedirectResponse
    {
        $user = $request->user();

        abort_if(! $user || ! $user->hasPermission('shift.capture.production'), 403);

        if ($shift->status !== 'open') {
            return back()->withErrors([
                'production' => 'Solo se puede registrar produccion en turnos abiertos.',
            ]);
        }

        $production = $shift->productions()->create([
            ...$request->validated(),
            'created_by' => $user->id,
        ]);

        $context = [
            'shift_id' => $shift->id,
            'production_id' => $production->id,
            'created_by' => $user->id,
            'metric_type' => $production->metric_type,
            'quantity' => $production->quantity,
            'unit' => $production->unit,
        ];
        logger()->info('operations.shift_production_created', $context);
        $this->eventRecorder->record('operations.shift_production_created', $context);

        return back()->with('status', "Production captured for shift {$shift->shift_code}.");
    }

    public function storeIncident(StoreShiftIncidentRequest $request, Shift $shift): RedirectResponse
    {
        $user = $request->user();

        abort_if(! $user || ! $user->hasPermission('shift.capture.incident'), 403);

        if ($shift->status !== 'open') {
            return back()->withErrors([
                'incident' => 'Solo se pueden registrar incidencias en turnos abiertos.',
            ]);
        }

        $incident = $shift->incidents()->create([
            ...$request->validated(),
            'is_sensitive' => (bool) $request->boolean('is_sensitive'),
            'created_by' => $user->id,
        ]);

        $context = [
            'shift_id' => $shift->id,
            'incident_id' => $incident->id,
            'created_by' => $user->id,
        ];
        logger()->info('operations.shift_incident_created', $context);
        $this->eventRecorder->record('operations.shift_incident_created', $context);

        return back()->with('status', "Incident captured for shift {$shift->shift_code}.");
    }

    public function storeEvidence(StoreShiftEvidenceRequest $request, Shift $shift): RedirectResponse
    {
        $user = $request->user();

        abort_if(! $user || ! $user->hasPermission('shift.capture.evidence'), 403);

        $incidentId = $request->has('shift_incident_id')
            ? $request->integer('shift_incident_id')
            : null;

        if ($incidentId !== null && ! $shift->incidents()->whereKey($incidentId)->exists()) {
            return back()->withErrors([
                'evidence' => 'La evidencia debe relacionarse con una incidencia del mismo turno.',
            ]);
        }

        $file = $request->file('file');
        $storedPath = $file->store("shift-evidences/{$shift->id}");

        $evidence = $shift->evidences()->create([
            'shift_incident_id' => $incidentId,
            'file_name' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize(),
            'uploaded_by' => $user->id,
        ]);

        $context = [
            'shift_id' => $shift->id,
            'evidence_id' => $evidence->id,
            'shift_incident_id' => $incidentId,
            'uploaded_by' => $user->id,
            'stored_path' => $storedPath,
        ];
        logger()->info('operations.shift_evidence_uploaded', $context);
        $this->eventRecorder->record('operations.shift_evidence_uploaded', $context);

        return back()->with('status', "Evidence uploaded for shift {$shift->shift_code}.");
    }

    public function downloadEvidence(Request $request, Shift $shift, ShiftEvidence $evidence): StreamedResponse
    {
        $user = $request->user();

        abort_if(! $user || ! $user->hasPermission('shift.capture.evidence'), 403);
        abort_if($evidence->shift_id !== $shift->id, 404);
        abort_unless(Storage::exists($evidence->stored_path), 404);

        return Storage::download(
            $evidence->stored_path,
            $evidence->file_name,
            [
                'Content-Type' => $evidence->mime_type ?? 'application/octet-stream',
            ],
        );
    }

    public function relinkEvidence(Request $request, Shift $shift, ShiftEvidence $evidence): RedirectResponse
    {
        $user = $request->user();

        abort_if(! $user || ! $user->hasPermission('shift.capture.evidence'), 403);
        abort_if($evidence->shift_id !== $shift->id, 404);

        $validated = $request->validate([
            'shift_incident_id' => ['nullable', 'integer', 'exists:shift_incidents,id'],
        ]);

        $incidentId = $validated['shift_incident_id'] ?? null;
        if ($incidentId !== null && ! $shift->incidents()->whereKey($incidentId)->exists()) {
            return back()->withErrors([
                'evidence' => 'La evidencia debe relacionarse con una incidencia del mismo turno.',
            ]);
        }

        $evidence->forceFill([
            'shift_incident_id' => $incidentId,
        ])->save();

        $context = [
            'shift_id' => $shift->id,
            'evidence_id' => $evidence->id,
            'shift_incident_id' => $incidentId,
            'updated_by' => $user->id,
        ];
        logger()->info('operations.shift_evidence_relinked', $context);
        $this->eventRecorder->record('operations.shift_evidence_relinked', $context);

        return back()->with('status', "Evidence relinked for shift {$shift->shift_code}.");
    }
}
