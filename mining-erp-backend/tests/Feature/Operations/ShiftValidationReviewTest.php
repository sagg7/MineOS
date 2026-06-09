<?php

namespace Tests\Feature\Operations;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftProduction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ShiftValidationReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_approve_shift_validation(): void
    {
        $user = $this->userWithPermission('shift.validation.review');
        $shift = Shift::query()->create([
            'shift_code' => 'VAL-A',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'volume',
            'quantity' => 120.5,
            'unit' => 'm3',
        ]);

        Sanctum::actingAs($user);

        $this->putJson("/api/v1/shifts/{$shift->id}/validation", [
            'decision' => 'approved',
            'notes' => 'Conciliacion cerrada contra produccion registrada.',
        ])
            ->assertOk()
            ->assertJsonPath('data.decision', 'approved')
            ->assertJsonPath('data.reviewed_by_name', $user->name);

        $this->getJson("/api/v1/shifts/{$shift->id}/validation")
            ->assertOk()
            ->assertJsonPath('data.decision', 'approved');

        self::assertDatabaseHas('shift_validations', [
            'shift_id' => $shift->id,
            'decision' => 'approved',
            'reviewed_by' => $user->id,
        ]);
    }

    public function test_cannot_approve_validation_for_open_shift(): void
    {
        $user = $this->userWithPermission('shift.validation.review');
        $shift = Shift::query()->create([
            'shift_code' => 'VAL-B',
            'front_id' => 'FR-02',
            'crew_name' => 'CREW-SUR',
            'supervisor_name' => 'Ana Perez',
            'status' => 'open',
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'advance',
            'quantity' => 8,
            'unit' => 'meters',
        ]);

        Sanctum::actingAs($user);

        $this->putJson("/api/v1/shifts/{$shift->id}/validation", [
            'decision' => 'approved',
        ])->assertUnprocessable();
    }

    public function test_user_without_permission_cannot_review_shift_validation(): void
    {
        $shift = Shift::query()->create([
            'shift_code' => 'VAL-C',
            'front_id' => 'FR-03',
            'crew_name' => 'CREW-MANTTO',
            'supervisor_name' => 'Mario Soto',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        Sanctum::actingAs(User::factory()->create());

        $this->putJson("/api/v1/shifts/{$shift->id}/validation", [
            'decision' => 'rework',
            'notes' => 'Falta soporte documental.',
        ])->assertForbidden();
    }

    public function test_reviewing_validation_with_stale_revision_returns_conflict_snapshot(): void
    {
        $user = $this->userWithPermission('shift.validation.review');
        $shift = Shift::query()->create([
            'shift_code' => 'VAL-D',
            'front_id' => 'FR-04',
            'crew_name' => 'CREW-CENTRO',
            'supervisor_name' => 'Rocio Diaz',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'volume',
            'quantity' => 88,
            'unit' => 'm3',
        ]);

        $shift->refresh()->forceFill([
            'updated_at' => now()->subMinutes(7),
        ])->saveQuietly();
        $staleRevision = $shift->fresh()->updated_at?->toIso8601String();
        $shift->fresh()->forceFill([
            'updated_at' => now(),
        ])->saveQuietly();

        Sanctum::actingAs($user);

        $this->putJson("/api/v1/shifts/{$shift->id}/validation", [
            'decision' => 'approved',
            'client_revision' => $staleRevision,
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'shift_revision_conflict')
            ->assertJsonPath('conflict.shift_id', $shift->id)
            ->assertJsonPath('conflict.current_shift.id', $shift->id);
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'operations-validation-reviewer',
            'label' => 'Operations Validation Reviewer',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
