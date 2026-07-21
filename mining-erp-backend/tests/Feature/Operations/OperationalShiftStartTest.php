<?php

namespace Tests\Feature\Operations;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class OperationalShiftStartTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_start_operational_shift_with_previous_measurement(): void
    {
        $user = $this->userWithPermission('shift.capture.create');
        $this->seedCatalogs();

        $previousShift = Shift::query()->create([
            'shift_code' => 'PREV-01',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Supervisor previo',
            'status' => 'closed',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/shift-operations/start', [
            'shift_code' => 'CUR-01',
            'supervisor_name' => 'Saul Garcia',
            'notes' => 'Arranque operacional',
            'segments' => [
                ['front_id' => 'FR-01', 'crew_code' => 'CREW-NORTE'],
                ['front_id' => 'FR-02', 'crew_code' => 'CREW-SUR', 'notes' => 'Soporte secundario'],
            ],
            'previous_measurement' => [
                'shift_id' => $previousShift->id,
                'front_id' => 'FR-01',
                'crew_code' => 'CREW-NORTE',
                'measured_at' => '2026-06-26T08:10:00Z',
                'advance_meters' => 14.5,
                'measured_volume' => 33.2,
                'comments' => 'Avance del turno anterior',
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.front_id', 'FR-01')
            ->assertJsonCount(2, 'data.segments')
            ->assertJsonPath('data.segments.1.front_id', 'FR-02')
            ->assertJsonPath('data.captured_measurements.0.advance_meters', 14.5);

        $generatedCode = $response->json('data.shift_code');

        self::assertIsString($generatedCode);
        self::assertNotSame('CUR-01', $generatedCode);
        self::assertMatchesRegularExpression('/^TUR-\d{8}-\d{4}$/', $generatedCode);

        self::assertDatabaseHas('shift_segments', [
            'shift_id' => 2,
            'front_id' => 'FR-02',
            'crew_code' => 'CREW-SUR',
        ]);

        self::assertDatabaseHas('shifts', [
            'id' => 2,
            'shift_code' => $generatedCode,
        ]);

        self::assertDatabaseHas('advance_measurements', [
            'shift_id' => $previousShift->id,
            'captured_for_shift_id' => 2,
            'front_id' => 'FR-01',
            'advance_meters' => 14.50,
        ]);
    }

    private function seedCatalogs(): void
    {
        ShiftFront::query()->create(['code' => 'FR-01', 'label' => 'Frente Norte']);
        ShiftFront::query()->create(['code' => 'FR-02', 'label' => 'Frente Sur']);

        ShiftCrew::query()->create(['code' => 'CREW-NORTE', 'label' => 'Cuadrilla Norte']);
        ShiftCrew::query()->create(['code' => 'CREW-SUR', 'label' => 'Cuadrilla Sur']);
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'operations-start-writer',
            'label' => 'Operations Start Writer',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
