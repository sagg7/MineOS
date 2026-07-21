<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operations\StartOperationalShiftRequest;
use App\Shared\Application\CreateOperationalShift;
use App\Shared\Application\OperationalEventRecorder;
use Illuminate\Http\JsonResponse;

final class OperationalShiftController extends Controller
{
    public function __construct(
        private readonly CreateOperationalShift $createOperationalShift,
        private readonly OperationalEventRecorder $eventRecorder,
    ) {}

    public function start(StartOperationalShiftRequest $request): JsonResponse
    {
        $payload = $request->validated();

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
            'data' => ShiftController::mapShiftPayload($shift),
        ], 201);
    }
}
