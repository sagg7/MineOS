<?php

namespace Tests\Feature\Operations;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use App\Modules\Operations\Models\ShiftIncident;
use App\Modules\Operations\Models\ShiftIncidentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ShiftCatalogAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_catalog_permission_cannot_manage_catalogs(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/admin/shift-catalogs/fronts', [
            'code' => 'FR-99',
            'label' => 'Frente Bloqueado',
        ])->assertForbidden();
    }

    public function test_authorized_user_can_create_update_list_and_delete_front(): void
    {
        Sanctum::actingAs($this->userWithPermission('operations.catalogs.manage'));

        $this->postJson('/api/v1/admin/shift-catalogs/fronts', [
            'code' => 'FR-99',
            'label' => 'Frente Inicial',
        ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'FR-99');

        $this->putJson('/api/v1/admin/shift-catalogs/fronts/FR-99', [
            'code' => 'FR-99B',
            'label' => 'Frente Actualizado',
        ])
            ->assertOk()
            ->assertJsonPath('data.code', 'FR-99B')
            ->assertJsonPath('data.label', 'Frente Actualizado');

        $this->getJson('/api/v1/admin/shift-catalogs')
            ->assertOk()
            ->assertJsonPath('data.fronts.0.code', 'FR-99B');

        $this->deleteJson('/api/v1/admin/shift-catalogs/fronts/FR-99B')
            ->assertNoContent();

        self::assertDatabaseMissing('shift_fronts', ['code' => 'FR-99B']);
    }

    public function test_catalog_code_must_be_unique_and_machine_safe(): void
    {
        Sanctum::actingAs($this->userWithPermission('operations.catalogs.manage'));

        ShiftCrew::query()->create([
            'code' => 'CREW-UNO',
            'label' => 'Cuadrilla Uno',
        ]);

        $this->postJson('/api/v1/admin/shift-catalogs/crews', [
            'code' => 'CREW UNO',
            'label' => 'Cuadrilla Invalida',
        ])->assertUnprocessable();

        $this->postJson('/api/v1/admin/shift-catalogs/crews', [
            'code' => 'CREW-UNO',
            'label' => 'Cuadrilla Duplicada',
        ])->assertUnprocessable();
    }

    public function test_authorized_user_can_manage_crews_and_incident_categories(): void
    {
        Sanctum::actingAs($this->userWithPermission('operations.catalogs.manage'));

        $this->postJson('/api/v1/admin/shift-catalogs/crews', [
            'code' => 'CREW-OPS',
            'label' => 'Cuadrilla Operaciones',
        ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'CREW-OPS');

        $this->putJson('/api/v1/admin/shift-catalogs/crews/CREW-OPS', [
            'code' => 'CREW-OPS',
            'label' => 'Cuadrilla Operaciones A',
        ])
            ->assertOk()
            ->assertJsonPath('data.label', 'Cuadrilla Operaciones A');

        $this->postJson('/api/v1/admin/shift-catalogs/incident-categories', [
            'code' => 'environment',
            'label' => 'Ambiental',
            'is_sensitive_default' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.is_sensitive_default', true);

        $this->putJson('/api/v1/admin/shift-catalogs/incident-categories/environment', [
            'code' => 'environment',
            'label' => 'Ambiental y seguridad',
            'is_sensitive_default' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.label', 'Ambiental y seguridad')
            ->assertJsonPath('data.is_sensitive_default', false);

        $this->deleteJson('/api/v1/admin/shift-catalogs/crews/CREW-OPS')
            ->assertNoContent();
        $this->deleteJson('/api/v1/admin/shift-catalogs/incident-categories/environment')
            ->assertNoContent();
    }

    public function test_catalog_entries_in_use_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->userWithPermission('operations.catalogs.manage'));

        ShiftFront::query()->create(['code' => 'FR-01', 'label' => 'Frente Norte']);
        ShiftCrew::query()->create(['code' => 'CREW-NORTE', 'label' => 'Cuadrilla Norte']);
        ShiftIncidentCategory::query()->create([
            'code' => 'safety',
            'label' => 'Seguridad',
            'is_sensitive_default' => true,
        ]);

        $shift = Shift::query()->create([
            'shift_code' => 'A',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'open',
        ]);
        ShiftIncident::query()->create([
            'shift_id' => $shift->id,
            'category' => 'safety',
            'description' => 'Evento sensible',
            'is_sensitive' => true,
        ]);

        $this->deleteJson('/api/v1/admin/shift-catalogs/fronts/FR-01')
            ->assertUnprocessable();
        $this->deleteJson('/api/v1/admin/shift-catalogs/crews/CREW-NORTE')
            ->assertUnprocessable();
        $this->deleteJson('/api/v1/admin/shift-catalogs/incident-categories/safety')
            ->assertUnprocessable();
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'catalog-admin',
            'label' => 'Catalog Admin',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
