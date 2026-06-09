<?php

namespace Tests\Feature\Operations;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ShiftIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_list_shifts(): void
    {
        $user = $this->userWithPermission('shift.capture.view');
        Shift::query()->create([
            'shift_code' => 'A',
            'front_id' => 'FR-01',
            'crew_name' => 'Crew Norte',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'open',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/shifts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.front_id', 'FR-01')
            ->assertJsonPath('data.0.operational_date', Shift::query()->firstOrFail()->created_at?->toDateString())
            ->assertJsonPath('data.0.revision', Shift::query()->firstOrFail()->updated_at?->toIso8601String());
    }

    public function test_authorized_user_can_filter_shifts_by_status(): void
    {
        $user = $this->userWithPermission('shift.capture.view');
        Shift::query()->create([
            'shift_code' => 'A',
            'front_id' => 'FR-01',
            'crew_name' => 'Crew Norte',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'open',
        ]);
        Shift::query()->create([
            'shift_code' => 'B',
            'front_id' => 'FR-02',
            'crew_name' => 'Crew Sur',
            'supervisor_name' => 'Ana Perez',
            'status' => 'closed',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/shifts?status=closed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.shift_code', 'B');
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'operations-reader',
            'label' => 'Operations Reader',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
