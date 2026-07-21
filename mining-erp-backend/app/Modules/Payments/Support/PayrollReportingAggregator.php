<?php

namespace App\Modules\Payments\Support;

use App\Modules\Payments\Models\PayrollAcknowledgement;
use App\Modules\Payments\Models\PayrollRun;
use Illuminate\Support\Collection;

final class PayrollReportingAggregator
{
    /**
     * @return array{
     *   metrics: array<string, int|float>,
     *   front_totals: Collection<int, array<string, int|float|string>>,
     *   signature_queue: Collection<int, array<string, int|float|string|null>>
     * }
     */
    public function build(): array
    {
        $runs = PayrollRun::query()
            ->with(['lines.shift', 'lines.operationalPayment', 'lines.acknowledgement', 'lines.bonuses'])
            ->latest('id')
            ->get();

        $lines = $runs->flatMap->lines->values();
        $acknowledgements = $lines->pluck('acknowledgement')->filter()->values();

        $frontTotals = $lines
            ->groupBy(fn ($line): string => $line->shift?->front_id ?: $line->operationalPayment?->front_id ?: __('panel.common.na'))
            ->map(fn (Collection $group, string $frontId): array => [
                'front_id' => $frontId,
                'payments' => $group->count(),
                'approved' => $group->filter(fn ($line): bool => $line->acknowledgement?->status === 'signed')->count(),
                'final_total' => round((float) $group->sum('final_amount'), 2),
                'bonus_total' => round((float) $group->sum('bonus_amount'), 2),
            ])
            ->sortByDesc('final_total')
            ->values();

        $signatureQueue = $acknowledgements
            ->where('status', 'pending')
            ->sortByDesc('delivered_at')
            ->map(fn (PayrollAcknowledgement $ack): array => [
                'run_id' => $ack->line?->payroll_run_id,
                'employee_name' => $ack->line?->employee_name,
                'front_id' => $ack->line?->shift?->front_id ?: $ack->line?->operationalPayment?->front_id,
                'final_amount' => (float) ($ack->line?->final_amount ?? 0),
                'delivery_channel' => $ack->delivery_channel,
                'delivery_target' => $ack->delivery_target,
                'public_url' => $ack->publicUrl(),
                'delivered_at' => $ack->delivered_at?->toDateTimeString(),
                'reminder_count' => (int) ($ack->reminder_count ?? 0),
                'status' => $ack->status,
            ])
            ->values();

        return [
            'metrics' => [
                'draft_runs' => $runs->where('status', 'draft')->count(),
                'pending_direction_runs' => $runs->where('status', 'pending_direction')->count(),
                'authorized_runs' => $runs->where('status', 'authorized')->count(),
                'line_count' => $lines->count(),
                'pending_signatures' => $acknowledgements->where('status', 'pending')->count(),
                'signed_signatures' => $acknowledgements->where('status', 'signed')->count(),
                'bonus_total' => round((float) $lines->sum('bonus_amount'), 2),
                'adjustment_total' => round((float) $lines->sum('adjustment_amount'), 2),
                'final_total' => round((float) $lines->sum('final_amount'), 2),
            ],
            'front_totals' => $frontTotals,
            'signature_queue' => $signatureQueue,
        ];
    }
}
