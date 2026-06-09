<?php

namespace Tests\Feature\Operations;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ShiftProductionStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_register_shift_production(): void
    {
        $user = $this->userWithPermission('shift.capture.production');
        $shift = Shift::query()->create([
            'shift_code' => 'A',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'open',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/productions", [
            'metric_type' => 'volume',
            'quantity' => 145.5,
            'unit' => 'm3',
            'notes' => 'Carga validada contra bitacora de campo.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.productions.0.metric_type', 'volume')
            ->assertJsonPath('data.productions.0.unit', 'm3');

        self::assertDatabaseHas('shift_productions', [
            'shift_id' => $shift->id,
            'metric_type' => 'volume',
            'unit' => 'm3',
        ]);
    }

    public function test_cannot_register_production_for_closed_shift(): void
    {
        $user = $this->userWithPermission('shift.capture.production');
        $shift = Shift::query()->create([
            'shift_code' => 'B',
            'front_id' => 'FR-02',
            'crew_name' => 'CREW-SUR',
            'supervisor_name' => 'Ana Perez',
            'status' => 'closed',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/productions", [
            'metric_type' => 'advance',
            'quantity' => 10,
            'unit' => 'meters',
        ])->assertUnprocessable();
    }

    public function test_registering_production_with_stale_revision_returns_conflict_snapshot(): void
    {
        $user = $this->userWithPermission('shift.capture.production');
        $shift = Shift::query()->create([
            'shift_code' => 'D',
            'front_id' => 'FR-04',
            'crew_name' => 'CREW-ESTE',
            'supervisor_name' => 'Luz Mena',
            'status' => 'open',
        ]);

        $shift->forceFill([
            'updated_at' => now()->subMinutes(10),
        ])->saveQuietly();
        $staleRevision = $shift->updated_at?->toIso8601String();
        $shift->forceFill([
            'updated_at' => now(),
        ])->saveQuietly();

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/productions", [
            'metric_type' => 'volume',
            'quantity' => 44.3,
            'unit' => 'm3',
            'client_revision' => $staleRevision,
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'shift_revision_conflict')
            ->assertJsonPath('conflict.shift_id', $shift->id)
            ->assertJsonPath('conflict.client_revision', $staleRevision)
            ->assertJsonPath('conflict.current_revision', $shift->fresh()->updated_at?->toIso8601String())
            ->assertJsonPath('conflict.current_shift.id', $shift->id);
    }

    public function test_user_without_permission_cannot_register_production(): void
    {
        $shift = Shift::query()->create([
            'shift_code' => 'C',
            'front_id' => 'FR-03',
            'crew_name' => 'CREW-MANTTO',
            'supervisor_name' => 'Mario Soto',
            'status' => 'open',
        ]);

        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/shifts/{$shift->id}/productions", [
            'metric_type' => 'equipment_hours',
            'quantity' => 6,
            'unit' => 'hours',
        ])->assertForbidden();
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'operations-production-writer',
            'label' => 'Operations Production Writer',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
