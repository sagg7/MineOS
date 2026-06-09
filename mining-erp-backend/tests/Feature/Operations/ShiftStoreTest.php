<?php

namespace Tests\Feature\Operations;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ShiftStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_create_shift(): void
    {
        $user = $this->userWithPermission('shift.capture.create');
        $this->seedCatalogs();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/shifts', [
            'shift_code' => 'A',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Saul Garcia',
            'notes' => 'Inicio de jornada',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.front_id', 'FR-01')
            ->assertJsonPath('data.revision', fn (string $revision): bool => $revision !== '');

        self::assertDatabaseCount('shifts', 1);
    }

    public function test_user_without_permission_cannot_create_shift(): void
    {
        $this->seedCatalogs();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/shifts', [
            'shift_code' => 'A',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Saul Garcia',
        ])->assertForbidden();
    }

    public function test_create_shift_requires_minimum_fields(): void
    {
        $user = $this->userWithPermission('shift.capture.create');

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/shifts', [])->assertUnprocessable();
    }

    private function seedCatalogs(): void
    {
        ShiftFront::query()->create([
            'code' => 'FR-01',
            'label' => 'Frente Norte',
        ]);

        ShiftCrew::query()->create([
            'code' => 'CREW-NORTE',
            'label' => 'Cuadrilla Norte',
        ]);
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'operations-writer',
            'label' => 'Operations Writer',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
