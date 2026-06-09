<?php

namespace App\Shared\Application;

use App\Modules\Operations\Models\Shift;
use Illuminate\Support\Facades\Lang;
use RuntimeException;

final class ShiftSyncConflict extends RuntimeException
{
    public function __construct(
        public readonly Shift $shift,
        public readonly ?string $clientRevision,
        public readonly ?string $currentRevision,
        ?string $message = null,
    ) {
        parent::__construct($message ?? Lang::get('api.shift.conflict_stale_revision'));
    }
}
