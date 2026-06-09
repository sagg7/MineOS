<?php

namespace Tests\Feature\Operations;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ShiftCloseTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_close_shift(): void
    {
        $user = $this->userWithPermission('shift.capture.close');
        $shift = Shift::query()->create([
            'shift_code' => 'A',
            'front_id' => 'FR-01',
            'crew_name' => 'Crew Norte',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'open',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');
    }

    public function test_closing_already_closed_shift_returns_error(): void
    {
        $user = $this->userWithPermission('shift.capture.close');
        $shift = Shift::query()->create([
            'shift_code' => 'B',
            'front_id' => 'FR-02',
            'crew_name' => 'Crew Sur',
            'supervisor_name' => 'Ana Perez',
            'status' => 'closed',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/close")
            ->assertUnprocessable();
    }

    public function test_closing_shift_with_stale_revision_returns_conflict_snapshot(): void
    {
        $user = $this->userWithPermission('shift.capture.close');
        $shift = Shift::query()->create([
            'shift_code' => 'C',
            'front_id' => 'FR-03',
            'crew_name' => 'Crew Oeste',
            'supervisor_name' => 'Mario Soto',
            'status' => 'open',
        ]);

        $shift->forceFill([
            'updated_at' => now()->subMinutes(5),
        ])->saveQuietly();
        $staleRevision = $shift->updated_at?->toIso8601String();
        $shift->forceFill([
            'updated_at' => now(),
        ])->saveQuietly();

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/close", [
            'client_revision' => $staleRevision,
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'shift_revision_conflict')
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
            'name' => 'operations-closer',
            'label' => 'Operations Closer',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
