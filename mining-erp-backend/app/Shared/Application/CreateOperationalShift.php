<?php

namespace App\Shared\Application;

use App\Modules\Operations\Models\AdvanceMeasurement;
use App\Modules\Operations\Models\Shift;
use Illuminate\Support\Facades\DB;

class CreateOperationalShift
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(array $payload, ?int $userId = null): Shift
    {
        /** @var Shift $shift */
        $shift = DB::transaction(function () use ($payload, $userId): Shift {
            $segments = $this->normalizeSegments($payload);
            $primarySegment = $segments[0];

            $shift = Shift::query()->create([
                'front_id' => $primarySegment['front_id'],
                'crew_name' => $primarySegment['crew_code'],
                'supervisor_name' => $payload['supervisor_name'],
                'notes' => $payload['notes'] ?? null,
                'status' => 'open',
                'created_by' => $userId,
            ]);

            foreach ($segments as $index => $segment) {
                $shift->segments()->create([
                    'sequence' => $index + 1,
                    'front_id' => $segment['front_id'],
                    'crew_code' => $segment['crew_code'],
                    'notes' => $segment['notes'] ?? null,
                    'started_at' => now(),
                    'created_by' => $userId,
                ]);
            }

            if (isset($payload['previous_measurement']) && is_array($payload['previous_measurement'])) {
                $measurement = $payload['previous_measurement'];

                AdvanceMeasurement::query()->create([
                    'shift_id' => $measurement['shift_id'],
                    'captured_for_shift_id' => $shift->id,
                    'front_id' => $measurement['front_id'],
                    'crew_code' => $measurement['crew_code'] ?? null,
                    'measured_at' => $measurement['measured_at'] ?? now()->toIso8601String(),
                    'advance_meters' => $measurement['advance_meters'],
                    'measured_volume' => $measurement['measured_volume'] ?? 0,
                    'comments' => $measurement['comments'] ?? null,
                    'recorded_by' => $userId,
                ]);
            }

            return $shift->fresh([
                'segments',
                'capturedMeasurements',
                'incidents',
                'evidences',
                'productions',
                'blastingReport',
                'haulageRecords.lines',
                'validation.reviewer',
            ]);
        });

        return $shift;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, array{front_id: string, crew_code: string, notes?: string|null}>
     */
    private function normalizeSegments(array $payload): array
    {
        if (isset($payload['segments']) && is_array($payload['segments']) && $payload['segments'] !== []) {
            /** @var array<int, array{front_id: string, crew_code: string, notes?: string|null}> $segments */
            $segments = array_values($payload['segments']);

            return $segments;
        }

        return [[
            'front_id' => $payload['front_id'],
            'crew_code' => $payload['crew_name'],
            'notes' => null,
        ]];
    }
}
