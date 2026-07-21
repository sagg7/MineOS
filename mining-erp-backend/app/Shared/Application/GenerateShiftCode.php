<?php

namespace App\Shared\Application;

use App\Modules\Operations\Models\Shift;
use Illuminate\Support\Carbon;

final class GenerateShiftCode
{
    public function handle(?Carbon $timestamp = null): string
    {
        $date = ($timestamp ?? now())->copy();
        $prefix = 'TUR-'.$date->format('Ymd').'-';

        $latestCode = Shift::query()
            ->where('shift_code', 'like', $prefix.'%')
            ->orderByDesc('shift_code')
            ->value('shift_code');

        $sequence = $latestCode === null
            ? 1
            : ((int) substr($latestCode, -4)) + 1;

        return sprintf('%s%04d', $prefix, $sequence);
    }
}
