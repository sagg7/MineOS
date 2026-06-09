<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use App\Modules\Operations\Models\ShiftIncident;
use App\Modules\Operations\Models\ShiftIncidentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CatalogConsoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_console_renders_catalog_rows(): void
    {
        $user = $this->userWithPermission('operations.catalogs.manage');
        ShiftFront::query()->create(['code' => 'FR-01', 'label' => 'Frente Norte']);
        ShiftCrew::query()->create(['code' => 'CREW-NORTE', 'label' => 'Cuadrilla Norte']);
        ShiftIncidentCategory::query()->create([
            'code' => 'safety',
            'label' => 'Safety',
            'is_sensitive_default' => true,
        ]);

        $this->get('/operations/catalogs')
            ->assertRedirect('/admin/shift-fronts');

        $this->actingAs($user)
            ->get('/admin/shift-fronts')
            ->assertOk()
            ->assertSee('Fronts')
            ->assertSee('FR-01');

        $this->actingAs($user)
            ->get('/admin/shift-crews')
            ->assertOk()
            ->assertSee('CREW-NORTE');

        $this->actingAs($user)
            ->get('/admin/shift-incident-categories')
            ->assertOk()
            ->assertSee('Safety');
    }

    public function test_catalog_console_shows_editable_controls_for_authorized_user(): void
    {
        $user = $this->userWithPermission('operations.catalogs.manage');
        ShiftFront::query()->create(['code' => 'FR-01', 'label' => 'Frente Norte']);

        $this->actingAs($user)
            ->get('/admin/shift-fronts')
            ->assertOk()
            ->assertSee('Edit')
            ->assertSee('Frente Norte');
    }

    public function test_authorized_web_user_can_create_update_and_delete_catalogs(): void
    {
        $user = $this->userWithPermission('operations.catalogs.manage');

        $this->actingAs($user)
            ->post(route('operations.catalogs.fronts.store'), [
                'code' => 'FR-99',
                'label' => 'Frente Inicial',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->actingAs($user)
            ->put(route('operations.catalogs.fronts.update', 'FR-99'), [
                'code' => 'FR-100',
                'label' => 'Frente Actualizado',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        self::assertDatabaseHas('shift_fronts', [
            'code' => 'FR-100',
            'label' => 'Frente Actualizado',
        ]);

        $this->actingAs($user)
            ->post(route('operations.catalogs.crews.store'), [
                'code' => 'CREW-OPS',
                'label' => 'Cuadrilla Operaciones',
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('operations.catalogs.incident-categories.store'), [
                'code' => 'environment',
                'label' => 'Ambiental',
                'is_sensitive_default' => '1',
            ])
            ->assertRedirect();

        self::assertDatabaseHas('shift_crews', ['code' => 'CREW-OPS']);
        self::assertDatabaseHas('shift_incident_categories', [
            'code' => 'environment',
            'is_sensitive_default' => true,
        ]);

        $this->actingAs($user)
            ->delete(route('operations.catalogs.fronts.destroy', 'FR-100'))
            ->assertRedirect();
        $this->actingAs($user)
            ->delete(route('operations.catalogs.crews.destroy', 'CREW-OPS'))
            ->assertRedirect();
        $this->actingAs($user)
            ->delete(route('operations.catalogs.incident-categories.destroy', 'environment'))
            ->assertRedirect();

        self::assertDatabaseMissing('shift_fronts', ['code' => 'FR-100']);
        self::assertDatabaseMissing('shift_crews', ['code' => 'CREW-OPS']);
        self::assertDatabaseMissing('shift_incident_categories', ['code' => 'environment']);
    }

    public function test_web_catalog_management_requires_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('operations.catalogs.fronts.store'), [
                'code' => 'FR-99',
                'label' => 'Frente Bloqueado',
            ])
            ->assertForbidden();
    }

    public function test_web_catalog_entries_in_use_cannot_be_deleted(): void
    {
        $user = $this->userWithPermission('operations.catalogs.manage');
        ShiftFront::query()->create(['code' => 'FR-01', 'label' => 'Frente Norte']);
        ShiftCrew::query()->create(['code' => 'CREW-NORTE', 'label' => 'Cuadrilla Norte']);
        ShiftIncidentCategory::query()->create([
            'code' => 'safety',
            'label' => 'Safety',
            'is_sensitive_default' => true,
        ]);

        $shift = Shift::query()->create([
            'shift_code' => 'CAT-WEB-01',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'open',
        ]);
        ShiftIncident::query()->create([
            'shift_id' => $shift->id,
            'category' => 'safety',
            'description' => 'Evento',
            'is_sensitive' => true,
        ]);

        $this->actingAs($user)
            ->delete(route('operations.catalogs.fronts.destroy', 'FR-01'))
            ->assertSessionHasErrors('catalog');
        $this->actingAs($user)
            ->delete(route('operations.catalogs.crews.destroy', 'CREW-NORTE'))
            ->assertSessionHasErrors('catalog');
        $this->actingAs($user)
            ->delete(route('operations.catalogs.incident-categories.destroy', 'safety'))
            ->assertSessionHasErrors('catalog');
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'web-catalog-admin',
            'label' => 'Web Catalog Admin',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
