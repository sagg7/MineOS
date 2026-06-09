<?php

namespace App\Modules\Operations\Support;

use App\Modules\Operations\Models\Shift;

final class ShiftConsoleState
{
    public static function validationStateForShift(Shift $shift): string
    {
        $productionsCount = $shift->productions_count ?? $shift->productions->count();
        $incidentsCount = $shift->incidents_count ?? $shift->incidents->count();
        $evidencesCount = $shift->evidences_count ?? $shift->evidences->count();

        return self::validationState(
            status: $shift->status,
            productionsCount: $productionsCount,
            incidentsCount: $incidentsCount,
            evidencesCount: $evidencesCount,
        );
    }

    public static function validationState(
        string $status,
        int $productionsCount,
        int $incidentsCount,
        int $evidencesCount,
    ): string {
        if ($productionsCount === 0 || $evidencesCount < $incidentsCount) {
            return 'attention';
        }

        if ($status === 'closed') {
            return 'ready';
        }

        return 'in_progress';
    }

    public static function varianceNote(
        int $productionsCount,
        int $incidentsCount,
        int $evidencesCount,
    ): string {
        if ($productionsCount === 0) {
            return 'missing production capture';
        }

        if ($evidencesCount < $incidentsCount) {
            return 'incident evidence gap';
        }

        if ($incidentsCount === 0) {
            return 'clean operational record';
        }

        return 'supported by evidence';
    }
}
