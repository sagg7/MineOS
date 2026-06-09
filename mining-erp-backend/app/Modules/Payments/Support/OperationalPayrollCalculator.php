<?php

namespace App\Modules\Payments\Support;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Payments\Models\PayrollRateRule;

final class OperationalPayrollCalculator
{
    /**
     * @return array{base_amount: float, concept: string, context: string}
     */
    public function calculate(Shift $shift): array
    {
        $metricRates = config('payments.metric_rates', []);
        $crewBonuses = config('payments.crew_bonuses', []);
        $crewCode = ShiftCrew::query()
            ->where('label', $shift->crew_name)
            ->value('code');

        $baseAmount = 0.0;
        $parts = [];

        foreach ($shift->productions as $production) {
            $metricType = (string) $production->metric_type;
            $unit = (string) $production->unit;
            $quantity = (float) $production->quantity;
            $rule = PayrollRateRule::query()
                ->where('is_active', true)
                ->where('metric_type', $metricType)
                ->where(function ($query) use ($shift): void {
                    $query->whereNull('front_id')
                        ->orWhere('front_id', $shift->front_id);
                })
                ->where(function ($query) use ($crewCode): void {
                    $query->whereNull('crew_code')
                        ->orWhere('crew_code', $crewCode);
                })
                ->where(function ($query) use ($unit): void {
                    $query->whereNull('unit')
                        ->orWhere('unit', $unit);
                })
                ->orderByRaw('CASE WHEN front_id IS NULL THEN 1 ELSE 0 END')
                ->orderByRaw('CASE WHEN crew_code IS NULL THEN 1 ELSE 0 END')
                ->first();

            $rate = (float) ($rule?->rate ?? $metricRates[$metricType] ?? config('payments.default_metric_rate', 1.0));

            $amount = round($quantity * $rate, 2);
            $baseAmount += $amount;
            $parts[] = "{$metricType} {$quantity}{$unit} x {$rate}";
        }

        $crewBonus = $this->resolveCrewBonus($shift->crew_name, $shift->front_id, $crewCode, $crewBonuses);

        if ($crewBonus > 0) {
            $baseAmount += $crewBonus;
            $parts[] = "bonus {$shift->crew_name} {$crewBonus}";
        }

        if ($baseAmount <= 0) {
            $baseAmount = (float) config('payments.minimum_base_amount', 0);
        }

        return [
            'base_amount' => round($baseAmount, 2),
            'concept' => __('panel.resources.payments.defaults.shift_concept'),
            'context' => implode(' | ', $parts),
        ];
    }

    /**
     * @param  array<string, int|float>  $crewBonuses
     */
    private function resolveCrewBonus(?string $crewName, ?string $frontId, ?string $crewCode, array $crewBonuses): float
    {
        if (blank($crewName)) {
            return 0.0;
        }

        $ruleBonus = (float) (PayrollRateRule::query()
            ->where('is_active', true)
            ->where(function ($query) use ($frontId): void {
                $query->whereNull('front_id')
                    ->orWhere('front_id', $frontId);
            })
            ->where(function ($query) use ($crewCode): void {
                $query->whereNull('crew_code')
                    ->orWhere('crew_code', $crewCode);
            })
            ->orderByDesc('crew_bonus')
            ->value('crew_bonus') ?? 0);

        if ($ruleBonus > 0) {
            return $ruleBonus;
        }

        foreach ($crewBonuses as $pattern => $bonus) {
            if (str_contains(strtolower($crewName), strtolower($pattern))) {
                return (float) $bonus;
            }
        }

        return 0.0;
    }
}
