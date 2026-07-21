<?php

namespace App\Modules\Payments\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class PayrollPeriodWindow
{
    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function fromReferenceDate(
        CarbonInterface|string $referenceDate,
        int $weekStartsOn,
    ): array {
        $reference = $referenceDate instanceof CarbonInterface
            ? CarbonImmutable::instance($referenceDate)
            : CarbonImmutable::parse($referenceDate);

        $start = $reference->startOfDay();

        while ($start->dayOfWeek !== $weekStartsOn) {
            $start = $start->subDay();
        }

        return [$start, $start->addDays(6)];
    }
}
