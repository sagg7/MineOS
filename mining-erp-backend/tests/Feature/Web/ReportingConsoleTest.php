<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftIncident;
use App\Modules\Operations\Models\ShiftProduction;
use App\Modules\Operations\Models\ShiftValidation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ReportingConsoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporting_console_renders_front_and_trend_sections(): void
    {
        $user = $this->userWithPermissions(['shift.capture.view']);
        $shift = Shift::query()->create([
            'shift_code' => 'REP-01',
            'front_id' => 'FR-07',
            'crew_name' => 'CREW-SIERRA',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'volume',
            'quantity' => 15,
            'unit' => 'm3',
        ]);

        ShiftIncident::query()->create([
            'shift_id' => $shift->id,
            'category' => 'safety',
            'description' => 'Observacion',
            'is_sensitive' => false,
        ]);

        ShiftValidation::query()->create([
            'shift_id' => $shift->id,
            'decision' => 'approved',
            'reviewed_at' => now(),
        ]);

        $this->get('/reporting/executive')
            ->assertRedirect('/admin/reporting/operations');

        $this->actingAs($user)
            ->get('/admin/reporting/operations')
            ->assertOk()
            ->assertSee('Reporte Operativo')
            ->assertSee('FR-07')
            ->assertSee('Tendencia')
            ->assertSee('Resumen por frente');
    }

    public function test_reporting_console_filters_and_exports_csv(): void
    {
        $shift = Shift::query()->create([
            'shift_code' => 'REP-02',
            'front_id' => 'FR-09',
            'crew_name' => 'CREW-EXPORT',
            'supervisor_name' => 'Ana Perez',
            'status' => 'open',
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        ShiftIncident::query()->create([
            'shift_id' => $shift->id,
            'category' => 'operations',
            'description' => 'Observacion exportable',
            'is_sensitive' => false,
        ]);

        $this->actingAs($this->userWithPermissions(['shift.capture.view']))
            ->get('/admin/reporting/operations?front_id=FR-09&status=open&only_evidence_gaps=1')
            ->assertOk()
            ->assertSee('FR-09');

        $this->get('/reporting/executive?export=csv')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader('content-disposition', 'attachment; filename=operations-reporting.csv');

        $this->get('/reporting/executive?export=pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=operations-reporting.pdf');
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function userWithPermissions(array $permissionNames): User
    {
        $role = Role::query()->create([
            'name' => 'reporting-panel-role',
            'label' => 'Reporting Panel Role',
        ]);

        $permissions = collect($permissionNames)->map(
            fn (string $permissionName) => Permission::query()->create([
                'name' => $permissionName,
                'label' => $permissionName,
                'module' => 'operations',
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
