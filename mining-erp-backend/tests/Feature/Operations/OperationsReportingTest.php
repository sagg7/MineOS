<?php

namespace Tests\Feature\Operations;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\HaulageRecord;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftBlastingReport;
use App\Modules\Operations\Models\ShiftEvidence;
use App\Modules\Operations\Models\ShiftIncident;
use App\Modules\Operations\Models\ShiftProduction;
use App\Modules\Operations\Models\ShiftSegment;
use App\Modules\Operations\Models\ShiftValidation;
use App\Modules\Topography\Models\TopographyConciliation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class OperationsReportingTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_read_operations_reporting(): void
    {
        $user = $this->userWithPermission('shift.capture.view');
        $readyShift = Shift::query()->create([
            'shift_code' => 'RPT-01',
            'front_id' => 'FR-01',
            'crew_name' => 'Crew Norte',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'closed',
        ]);
        $readyShift->forceFill([
            'created_at' => '2026-04-21 08:00:00',
            'updated_at' => '2026-04-21 08:00:00',
        ])->save();
        ShiftProduction::query()->create([
            'shift_id' => $readyShift->id,
            'metric_type' => 'volume',
            'quantity' => 10,
            'unit' => 'm3',
        ]);
        ShiftSegment::query()->create([
            'shift_id' => $readyShift->id,
            'sequence' => 1,
            'front_id' => 'FR-01',
            'crew_code' => 'CREW-01',
        ]);
        ShiftBlastingReport::query()->create([
            'shift_id' => $readyShift->id,
            'blast_hole_count' => 8,
            'blast_hole_type' => 'avance',
            'loaded_hole_count' => 8,
            'fired' => true,
        ]);
        HaulageRecord::query()->create([
            'shift_id' => $readyShift->id,
            'equipment_type' => 'scooptram',
            'operator_name' => 'Operador Uno',
            'front_id' => 'FR-01',
            'bucket_count' => 4,
            'trip_count' => 2,
        ]);
        $incident = ShiftIncident::query()->create([
            'shift_id' => $readyShift->id,
            'category' => 'safety',
            'description' => 'Observacion',
            'is_sensitive' => false,
        ]);
        ShiftEvidence::query()->create([
            'shift_id' => $readyShift->id,
            'shift_incident_id' => $incident->id,
            'file_name' => 'ready.jpg',
            'stored_path' => 'shift-evidences/ready.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1024,
        ]);
        ShiftValidation::query()->create([
            'shift_id' => $readyShift->id,
            'decision' => 'approved',
            'reviewed_at' => '2026-04-21 10:00:00',
        ]);

        $gapShift = Shift::query()->create([
            'shift_code' => 'RPT-02',
            'front_id' => 'FR-02',
            'crew_name' => 'Crew Sur',
            'supervisor_name' => 'Ana Perez',
            'status' => 'open',
        ]);
        $gapShift->forceFill([
            'created_at' => '2026-04-22 08:00:00',
            'updated_at' => '2026-04-22 08:00:00',
        ])->save();
        ShiftIncident::query()->create([
            'shift_id' => $gapShift->id,
            'category' => 'equipment',
            'description' => 'Equipo detenido',
            'is_sensitive' => false,
        ]);
        $conciliation = TopographyConciliation::query()->create([
            'front_id' => 'FR-02',
            'measured_on' => '2026-04-22',
            'measured_volume' => 12,
            'reported_volume' => 0,
            'difference_volume' => 12,
            'status' => 'pending',
            'responsible_name' => 'Topo',
        ]);
        $conciliation->syncRelatedShifts([$gapShift->id]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/reporting/operations')
            ->assertOk()
            ->assertJsonPath('data.metrics.shifts', 2)
            ->assertJsonPath('data.metrics.segments', 1)
            ->assertJsonPath('data.metrics.blasting_reports', 1)
            ->assertJsonPath('data.metrics.haulage_records', 1)
            ->assertJsonPath('data.metrics.topography_links', 1)
            ->assertJsonPath('data.metrics.closed', 1)
            ->assertJsonPath('data.metrics.closure_rate', 50)
            ->assertJsonPath('data.metrics.evidence_gap', 1)
            ->assertJsonPath('data.fronts.0.front_id', 'FR-01')
            ->assertJsonPath('data.trend.0.date', '2026-04-21');
    }

    public function test_operations_reporting_filters_evidence_gaps_and_dates(): void
    {
        $user = $this->userWithPermission('shift.capture.view');
        $oldShift = Shift::query()->create([
            'shift_code' => 'RPT-OLD',
            'front_id' => 'FR-01',
            'crew_name' => 'Crew Norte',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'closed',
        ]);
        $oldShift->forceFill([
            'created_at' => '2026-04-20 08:00:00',
            'updated_at' => '2026-04-20 08:00:00',
        ])->save();
        $gapShift = Shift::query()->create([
            'shift_code' => 'RPT-GAP',
            'front_id' => 'FR-02',
            'crew_name' => 'Crew Sur',
            'supervisor_name' => 'Ana Perez',
            'status' => 'open',
        ]);
        $gapShift->forceFill([
            'created_at' => '2026-04-22 08:00:00',
            'updated_at' => '2026-04-22 08:00:00',
        ])->save();
        ShiftIncident::query()->create([
            'shift_id' => $gapShift->id,
            'category' => 'equipment',
            'description' => 'Equipo detenido',
            'is_sensitive' => false,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/reporting/operations?date_from=2026-04-22&date_to=2026-04-22&only_evidence_gaps=1')
            ->assertOk()
            ->assertJsonPath('data.metrics.shifts', 1)
            ->assertJsonPath('data.metrics.evidence_gap', 1)
            ->assertJsonPath('data.fronts.0.front_id', 'FR-02')
            ->assertJsonPath('data.filters.only_evidence_gaps', true);
    }

    public function test_operations_productivity_reporting_groups_by_metric_and_unit(): void
    {
        $user = $this->userWithPermission('shift.capture.view');
        $shift = Shift::query()->create([
            'shift_code' => 'RPT-PROD-01',
            'front_id' => 'FR-10',
            'crew_name' => 'Crew Ledger',
            'supervisor_name' => 'Iris Vega',
            'status' => 'closed',
        ]);
        $shift->forceFill([
            'created_at' => '2026-04-22 09:00:00',
            'updated_at' => '2026-04-22 09:00:00',
        ])->save();

        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'volume',
            'quantity' => 15.5,
            'unit' => 'm3',
        ]);
        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'volume',
            'quantity' => 10.0,
            'unit' => 'm3',
        ]);
        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'distance',
            'quantity' => 120.0,
            'unit' => 'm',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/reporting/operations/productivity?date_from=2026-04-22&date_to=2026-04-22')
            ->assertOk()
            ->assertJsonPath('data.summary.groups', 2)
            ->assertJsonPath('data.summary.entries', 3)
            ->assertJsonPath('data.productivity.0.metric_type', 'distance')
            ->assertJsonPath('data.productivity.0.unit', 'm')
            ->assertJsonPath('data.productivity.0.total_quantity', 120)
            ->assertJsonPath('data.productivity.1.metric_type', 'volume')
            ->assertJsonPath('data.productivity.1.entries', 2)
            ->assertJsonPath('data.productivity.1.total_quantity', 25.5);
    }

    public function test_operations_reporting_returns_empty_payload_when_filters_match_nothing(): void
    {
        $user = $this->userWithPermission('shift.capture.view');
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/reporting/operations?front_id=FR-404&date_from=2026-04-23&date_to=2026-04-23')
            ->assertOk()
            ->assertJsonPath('data.metrics.shifts', 0)
            ->assertJsonPath('data.metrics.closure_rate', 0)
            ->assertJsonPath('data.fronts', [])
            ->assertJsonPath('data.trend', []);

        $this->getJson('/api/v1/reporting/operations/productivity?front_id=FR-404')
            ->assertOk()
            ->assertJsonPath('data.summary.groups', 0)
            ->assertJsonPath('data.summary.entries', 0)
            ->assertJsonPath('data.summary.total_quantity', 0)
            ->assertJsonPath('data.productivity', []);
    }

    public function test_operations_reporting_requires_permission(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/reporting/operations')
            ->assertForbidden();
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'operations-reporter',
            'label' => 'Operations Reporter',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
