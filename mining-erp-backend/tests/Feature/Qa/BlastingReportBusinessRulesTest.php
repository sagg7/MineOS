<?php

namespace Tests\Feature\Qa;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Qa\Concerns\BuildsQaActors;
use Tests\TestCase;

/**
 * FASE 5 — Barrenación.
 *
 * The audit states two unambiguous business rules for the blasting report:
 *   1. "Barrenos cargados no puede superar barrenos realizados"
 *      => loaded_hole_count MUST be <= blast_hole_count.
 *   2. "Disparados requiere barrenos cargados"
 *      => fired = true MUST require loaded_hole_count > 0.
 *
 * These tests exercise the real API endpoint against the DB.
 */
final class BlastingReportBusinessRulesTest extends TestCase
{
    use BuildsQaActors;
    use RefreshDatabase;

    public function test_loaded_holes_cannot_exceed_drilled_holes(): void
    {
        $user = $this->actorWithPermissions(['shift.capture.production']);
        $shift = $this->openShift();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/blasting-report", [
            'blast_hole_count' => 10,
            'blast_hole_type' => 'avance',
            'loaded_hole_count' => 25,
            'fired' => false,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('loaded_hole_count');

        $this->assertDatabaseCount('shift_blasting_reports', 0);
    }

    public function test_fired_requires_at_least_one_loaded_hole(): void
    {
        $user = $this->actorWithPermissions(['shift.capture.production']);
        $shift = $this->openShift();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/blasting-report", [
            'blast_hole_count' => 10,
            'blast_hole_type' => 'tumbe',
            'loaded_hole_count' => 0,
            'fired' => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('fired');

        $this->assertDatabaseCount('shift_blasting_reports', 0);
    }

    public function test_valid_blasting_report_is_still_accepted(): void
    {
        $user = $this->actorWithPermissions(['shift.capture.production']);
        $shift = $this->openShift();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/blasting-report", [
            'blast_hole_count' => 18,
            'blast_hole_type' => 'avance',
            'loaded_hole_count' => 16,
            'fired' => true,
        ])->assertCreated();

        $this->assertDatabaseHas('shift_blasting_reports', [
            'shift_id' => $shift->id,
            'blast_hole_count' => 18,
            'loaded_hole_count' => 16,
            'fired' => true,
        ]);
    }
}
