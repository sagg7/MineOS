<?php

namespace Tests\Feature\Operations;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use App\Modules\Operations\Models\ShiftIncidentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ShiftCatalogIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_list_shift_catalogs(): void
    {
        $user = $this->userWithPermission('shift.capture.view');

        ShiftFront::query()->create(['code' => 'FR-01', 'label' => 'Frente Norte']);
        ShiftCrew::query()->create(['code' => 'CREW-NORTE', 'label' => 'Cuadrilla Norte']);
        ShiftIncidentCategory::query()->create([
            'code' => 'safety',
            'label' => 'Seguridad',
            'is_sensitive_default' => true,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/shift-catalogs')
            ->assertOk()
            ->assertJsonPath('data.fronts.0.code', 'FR-01')
            ->assertJsonPath('data.crews.0.code', 'CREW-NORTE')
            ->assertJsonPath('data.incident_categories.0.code', 'safety');
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'operations-catalog-reader',
            'label' => 'Operations Catalog Reader',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
