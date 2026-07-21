<?php

namespace Tests\Feature\Operations;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftSegment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ShiftOperationalCaptureTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_register_blasting_report(): void
    {
        $user = $this->userWithPermission('shift.capture.production');
        $shift = Shift::query()->create([
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-A',
            'supervisor_name' => 'Supervisor Uno',
            'status' => 'open',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/blasting-report", [
            'blast_hole_count' => 18,
            'blast_hole_type' => 'avance',
            'loaded_hole_count' => 16,
            'fired' => true,
            'notes' => 'Cierre tecnico del frente principal',
        ])
            ->assertCreated()
            ->assertJsonPath('data.blasting_report.blast_hole_count', 18)
            ->assertJsonPath('data.blasting_report.fired', true);

        $this->assertDatabaseHas('shift_blasting_reports', [
            'shift_id' => $shift->id,
            'blast_hole_count' => 18,
            'blast_hole_type' => 'avance',
            'loaded_hole_count' => 16,
        ]);
    }

    public function test_authorized_user_can_register_haulage_record(): void
    {
        $user = $this->userWithPermission('shift.capture.production');
        $shift = Shift::query()->create([
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-A',
            'supervisor_name' => 'Supervisor Uno',
            'status' => 'open',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/haulage-records", [
            'equipment_type' => 'scooptram',
            'operator_name' => 'Operador 7',
            'front_id' => 'FR-01',
            'bucket_count' => 12,
            'notes' => 'Acarreo de arranque',
            'lines' => [
                [
                    'origin_type' => 'front',
                    'origin_reference' => 'FR-01',
                    'destination_type' => 'yard',
                    'destination_reference' => 'Patio norte',
                    'bucket_count' => 12,
                ],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.haulage_records.0.equipment_type', 'scooptram')
            ->assertJsonPath('data.haulage_records.0.lines.0.destination_type', 'yard');

        $this->assertDatabaseHas('haulage_records', [
            'shift_id' => $shift->id,
            'equipment_type' => 'scooptram',
            'operator_name' => 'Operador 7',
        ]);

        $this->assertDatabaseHas('haulage_lines', [
            'destination_type' => 'yard',
            'destination_reference' => 'Patio norte',
            'bucket_count' => 12,
        ]);
    }

    public function test_authorized_user_can_close_segment(): void
    {
        $user = $this->userWithPermission('shift.capture.close');
        $shift = Shift::query()->create([
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-A',
            'supervisor_name' => 'Supervisor Uno',
            'status' => 'open',
        ]);
        $segment = ShiftSegment::query()->create([
            'shift_id' => $shift->id,
            'sequence' => 1,
            'front_id' => 'FR-01',
            'crew_code' => 'CREW-A',
            'started_at' => now()->subHours(2),
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/segments/{$segment->id}/close")
            ->assertOk()
            ->assertJsonPath('data.segments.0.id', $segment->id);

        $this->assertDatabaseHas('shift_segments', [
            'id' => $segment->id,
        ]);
        $this->assertNotNull($segment->fresh()->ended_at);
    }

    public function test_shift_close_is_blocked_when_segments_remain_open(): void
    {
        $user = $this->userWithPermission('shift.capture.close');
        $shift = Shift::query()->create([
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-A',
            'supervisor_name' => 'Supervisor Uno',
            'status' => 'open',
        ]);
        ShiftSegment::query()->create([
            'shift_id' => $shift->id,
            'sequence' => 1,
            'front_id' => 'FR-01',
            'crew_code' => 'CREW-A',
            'started_at' => now()->subHours(2),
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/shifts/{$shift->id}/close")
            ->assertStatus(422)
            ->assertJsonPath(
                'message',
                __('api.shift.close_requires_closed_segments'),
            );
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);

        $role = Role::query()->create([
            'name' => 'operations-capture-writer',
            'label' => 'Operations Capture Writer',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
