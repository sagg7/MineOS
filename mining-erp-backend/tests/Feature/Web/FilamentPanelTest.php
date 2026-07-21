<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class FilamentPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_filament_login_page_is_available(): void
    {
        $this->get('/admin/login')
            ->assertOk();
    }

    public function test_authorized_user_can_access_filament_operations_pages(): void
    {
        $user = $this->activeUserWithPermissions([
            'system.admin',
            'users.view',
            'roles.view',
            'permissions.view',
            'system.audit.view',
            'system.security.view',
            'system.logs.view',
            'reporting.operations.view',
            'reporting.payments.view',
            'reporting.supply_chain.view',
            'reporting.compliance.view',
            'operations.validation.view',
            'operations.conflicts.view',
            'operations.action_center.view',
            'shifts.view',
            'productions.view',
            'incidents.view',
            'evidences.view',
            'validations.view',
            'shift.capture.view',
            'shift.validation.review',
            'catalogs.fronts.view',
            'catalogs.crews.view',
            'catalogs.incident_categories.view',
            'topography.conciliations.view',
            'payments.operational.view',
            'payments.rates.view',
            'payroll.periods.view',
            'payroll.runs.view',
            'payroll.acknowledgements.view',
            'equipment.consumptions.view',
            'warehouse.allocations.view',
            'warehouse.requisitions.view',
            'purchases.requests.view',
            'supply.items.view',
            'environment.findings.view',
            'employees.view',
            'employee.documents.view',
            'safety.talks.view',
            'training.sessions.view',
            'workflow.policies.view',
            'shift_segments.view',
            'advance_measurements.view',
            'blasting_reports.view',
            'haulage_records.view',
            'operations.catalogs.manage',
        ]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/shifts')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/shift-productions')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/shift-incidents')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/shift-evidences')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/shift-validations')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/operations/validation')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/reporting/operations')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/reporting/payroll')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/reporting/supply-chain')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/reporting/compliance')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/shift-fronts')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/topography-conciliations')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/operational-payments')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/payroll-rate-rules')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/payroll-periods')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/payroll-runs')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/payroll-acknowledgements')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/equipment-consumptions')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/warehouse-consumption-allocations')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/warehouse-requisitions')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/purchase-requests')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/supply-items')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/environmental-findings')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/employees')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/employee-documents')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/safety-talks')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/training-sessions')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/workflow-deadline-policies')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/shift-segments')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/advance-measurements')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/blasting-reports')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/haulage-records')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/operations/conflicts')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/operations/action-center')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/system/audit')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/system/security')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/system/logs')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/system/notifications')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/profile')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/users')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/roles')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/permissions')
            ->assertOk();
    }

    public function test_profile_uses_client_facing_spanish_labels(): void
    {
        $user = $this->activeUserWithPermissions([
            'system.admin',
        ]);

        $user->update(['preferred_locale' => 'es']);

        $this->actingAs($user)
            ->withSession(['locale' => 'es'])
            ->get('/admin/profile')
            ->assertOk()
            ->assertSee('Correo electrónico')
            ->assertSee('Español')
            ->assertDontSee('panel.profile.fields.email');
    }

    public function test_authenticated_user_preferences_are_persisted(): void
    {
        $user = $this->activeUserWithPermissions([
            'system.admin',
            'users.view',
            'shift.capture.view',
        ]);

        $this->actingAs($user)
            ->post('/preferences/theme', ['theme' => 'dark'])
            ->assertNoContent();

        $this->assertSame('dark', $user->fresh()->preferred_theme);

        $this->actingAs($user)
            ->post('/locale/en')
            ->assertRedirect();

        $this->assertSame('en', $user->fresh()->preferred_locale);

        $this->actingAs($user)
            ->get('/admin/profile')
            ->assertOk()
            ->assertSee('Perfil', escape: false);
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function activeUserWithPermissions(array $permissionNames): User
    {
        $role = Role::query()->create([
            'name' => 'panel-role',
            'label' => 'Panel role',
        ]);

        $permissions = collect($permissionNames)->map(
            fn (string $permissionName) => Permission::query()->create([
                'name' => $permissionName,
                'label' => $permissionName,
                'module' => 'system',
            ]),
        );

        $role->permissions()->sync($permissions->pluck('id')->all());

        $user = User::factory()->create([
            'is_active' => true,
        ]);
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
