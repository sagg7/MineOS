<?php

namespace Tests\Feature\Qa;

use App\Models\WorkflowDeadlinePolicy;
use App\Models\WorkflowNotification;
use App\Modules\Operations\Models\Shift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Qa\Concerns\BuildsQaActors;
use Tests\TestCase;

/**
 * FASE 7 / FASE 17 / FASE 20 — Notificaciones idempotentes.
 *
 * The audit requires that overdue-shift reminders:
 *   - "Evita duplicados"
 *   - "Las alertas son idempotentes"
 *
 * The deadline command runs hourly. If it re-notifies the same overdue shift on
 * every run while the previous reminder is still unread, recipients are spammed.
 * This test runs the command twice and asserts a single unread reminder survives.
 */
final class WorkflowReminderIdempotencyTest extends TestCase
{
    use BuildsQaActors;
    use RefreshDatabase;

    public function test_overdue_shift_reminder_is_not_duplicated_across_runs(): void
    {
        Notification::fake();

        $supervisor = $this->actorWithPermissions(['shift.capture.create']);

        $lateShift = Shift::query()->create([
            'shift_code' => 'SH-LATE-QA',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Supervisor QA',
            'status' => 'open',
        ]);
        $lateShift->forceFill([
            'created_at' => now()->subHours(48),
            'updated_at' => now()->subHours(48),
        ])->saveQuietly();

        WorkflowDeadlinePolicy::query()->updateOrCreate(
            ['policy_key' => 'missing_shift_report'],
            [
                'label' => 'Aviso por reporte de turno faltante',
                'is_active' => true,
                'hour_threshold' => 20,
                'channel' => 'internal',
                'settings' => ['target_permission' => 'shift.capture.create'],
            ],
        );

        Artisan::call('mineos:process-workflow-deadlines');
        Artisan::call('mineos:process-workflow-deadlines');

        $reminders = WorkflowNotification::query()
            ->where('user_id', $supervisor->id)
            ->where('domain', 'operations')
            ->whereNull('read_at')
            ->count();

        $this->assertSame(
            1,
            $reminders,
            'Overdue-shift reminder must be idempotent while the previous alert is unread.',
        );
    }
}
