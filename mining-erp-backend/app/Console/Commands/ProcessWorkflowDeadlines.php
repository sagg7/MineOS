<?php

namespace App\Console\Commands;

use App\Models\WorkflowDeadlinePolicy;
use App\Modules\Operations\Models\Shift;
use App\Modules\Payments\Models\PayrollAcknowledgement;
use App\Shared\Application\WorkflowNotifier;
use Illuminate\Console\Command;

class ProcessWorkflowDeadlines extends Command
{
    protected $signature = 'mineos:process-workflow-deadlines';

    protected $description = 'Process operational reminders and payroll acknowledgement deadlines.';

    public function handle(WorkflowNotifier $notifier): int
    {
        $this->processMissingShiftReports($notifier);
        $this->processUnsignedPayrollAcknowledgements();

        return self::SUCCESS;
    }

    protected function processMissingShiftReports(WorkflowNotifier $notifier): void
    {
        $policy = WorkflowDeadlinePolicy::query()
            ->where('policy_key', 'missing_shift_report')
            ->where('is_active', true)
            ->first();

        if (! $policy || blank($policy->hour_threshold)) {
            return;
        }

        $staleShifts = Shift::query()
            ->where('status', 'open')
            ->where('created_at', '<=', now()->subHours((int) $policy->hour_threshold))
            ->doesntHave('productions')
            ->doesntHave('incidents')
            ->doesntHave('evidences')
            ->doesntHave('blastingReport')
            ->doesntHave('haulageRecords')
            ->get();

        foreach ($staleShifts as $shift) {
            $notifier->notifyUsersWithPermissions(
                permissionNames: [$policy->settings['target_permission'] ?? 'shift.capture.create'],
                title: "Reporte faltante de turno {$shift->shift_code}",
                body: "El turno {$shift->shift_code} sigue sin captura operativa despues del umbral configurado.",
                domain: 'operations',
                severity: 'warning',
                deduplicate: true,
            );
        }
    }

    protected function processUnsignedPayrollAcknowledgements(): void
    {
        $policy = WorkflowDeadlinePolicy::query()
            ->where('policy_key', 'unsigned_payroll_acknowledgement')
            ->where('is_active', true)
            ->first();

        if (! $policy || blank($policy->reminder_after_hours)) {
            return;
        }

        $hours = (int) $policy->reminder_after_hours;

        PayrollAcknowledgement::query()
            ->with('line.employee')
            ->where('status', $policy->settings['target_status'] ?? 'pending')
            ->where(function ($query) use ($hours): void {
                $query->where(function ($delivered) use ($hours): void {
                    $delivered->whereNotNull('delivered_at')
                        ->where('delivered_at', '<=', now()->subHours($hours))
                        ->whereNull('last_reminded_at');
                })->orWhere(function ($reminded) use ($hours): void {
                    $reminded->whereNotNull('last_reminded_at')
                        ->where('last_reminded_at', '<=', now()->subHours($hours));
                });
            })
            ->get()
            ->each(fn (PayrollAcknowledgement $acknowledgement) => $acknowledgement->remind());
    }
}
