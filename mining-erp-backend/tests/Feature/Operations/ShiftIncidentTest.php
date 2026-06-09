<?php

namespace Tests\Feature\Operations;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftIncidentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ShiftIncidentTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_add_incident_to_open_shift(): void
    {
        $user = $this->userWithPermission('shift.capture.incident');
        $this->seedCategories();
        $shift = Shift::query()->create([
            'shift_code' => 'A',
            'front_id' => 'FR-01',
            'crew_name' => 'Crew Norte',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'open',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/incidents", [
            'category' => 'safety',
            'description' => 'Uso de EPP incompleto',
            'is_sensitive' => true,
        ])
            ->assertCreated()
            ->assertJsonCount(1, 'data.incidents')
            ->assertJsonPath('data.incidents.0.category', 'safety');
    }

    public function test_incident_cannot_be_added_to_closed_shift(): void
    {
        $user = $this->userWithPermission('shift.capture.incident');
        $this->seedCategories();
        $shift = Shift::query()->create([
            'shift_code' => 'B',
            'front_id' => 'FR-02',
            'crew_name' => 'Crew Sur',
            'supervisor_name' => 'Ana Perez',
            'status' => 'closed',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/incidents", [
            'category' => 'safety',
            'description' => 'Intento sobre turno cerrado',
        ])->assertUnprocessable();
    }

    private function seedCategories(): void
    {
        ShiftIncidentCategory::query()->create([
            'code' => 'safety',
            'label' => 'Seguridad',
            'is_sensitive_default' => true,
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
            'name' => 'operations-incident-writer',
            'label' => 'Operations Incident Writer',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
