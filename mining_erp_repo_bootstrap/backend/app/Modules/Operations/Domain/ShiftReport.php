<?php

namespace App\Modules\Operations\Domain;

final class ShiftReport
{
    public function __construct(
        public readonly string $id,
        public readonly string $shiftCode,
        public readonly string $frontId,
        public readonly string $supervisorId,
    ) {}
}
