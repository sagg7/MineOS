<?php

namespace App\Shared\Application;

use App\Modules\Operations\Models\Shift;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Lang;

final class EnsureShiftRevisionMatches
{
    public function handle(Shift $shift, ?string $clientRevision): void
    {
        if ($clientRevision === null || $shift->updated_at === null) {
            return;
        }

        $currentRevision = $shift->updated_at->toIso8601String();

        try {
            $clientInstant = CarbonImmutable::parse($clientRevision);
        } catch (\Throwable) {
            throw new ShiftSyncConflict(
                shift: $shift,
                clientRevision: $clientRevision,
                currentRevision: $currentRevision,
                message: Lang::get('api.shift.invalid_client_revision'),
            );
        }

        if (! $clientInstant->equalTo($shift->updated_at->toImmutable())) {
            throw new ShiftSyncConflict(
                shift: $shift,
                clientRevision: $clientRevision,
                currentRevision: $currentRevision,
            );
        }
    }
}
