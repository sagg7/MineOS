<?php

namespace Tests\Feature\Qa;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftEvidence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Qa\Concerns\BuildsQaActors;
use Tests\TestCase;

/**
 * FASE 3 / FASE 19 — Backend permission & object-ownership enforcement.
 *
 * "Ocultar un botón no constituye autorización." These scenarios hit the API
 * directly, bypassing any UI affordances, to prove the backend enforces both
 * permission checks and object ownership (IDOR/BOLA).
 */
final class PermissionEnforcementApiTest extends TestCase
{
    use BuildsQaActors;
    use RefreshDatabase;

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->getJson('/api/v1/shifts')->assertUnauthorized();
    }

    public function test_viewer_cannot_create_shift(): void
    {
        $viewer = $this->actorWithPermissions(['shift.capture.view']);
        Sanctum::actingAs($viewer);

        $this->postJson('/api/v1/shifts', [
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Intruso',
        ])->assertForbidden();

        $this->assertDatabaseCount('shifts', 0);
    }

    public function test_viewer_cannot_close_shift(): void
    {
        $viewer = $this->actorWithPermissions(['shift.capture.view']);
        $shift = $this->openShift();
        Sanctum::actingAs($viewer);

        $this->postJson("/api/v1/shifts/{$shift->id}/close")->assertForbidden();

        $this->assertSame('open', $shift->fresh()->status);
    }

    public function test_evidence_cannot_be_downloaded_through_a_foreign_shift(): void
    {
        $user = $this->actorWithPermissions(['shift.capture.evidence']);
        $shiftA = $this->openShift();
        $shiftB = $this->openShift(['front_id' => 'FR-02']);

        $evidence = ShiftEvidence::query()->create([
            'shift_id' => $shiftA->id,
            'file_name' => 'a.pdf',
            'stored_path' => 'shift-evidences/a.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 10,
        ]);

        Sanctum::actingAs($user);

        // Same evidence id, but addressed through shift B → must not resolve.
        $this->getJson("/api/v1/shifts/{$shiftB->id}/evidences/{$evidence->id}/download")
            ->assertNotFound();
    }

    public function test_stale_client_revision_blocks_production_write(): void
    {
        $user = $this->actorWithPermissions(['shift.capture.production']);
        $shift = $this->openShift();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/productions", [
            'metric_type' => 'volume',
            'quantity' => 5,
            'unit' => 'm3',
            'client_revision' => now()->subDay()->toIso8601String(),
        ])->assertStatus(409);
    }
}
