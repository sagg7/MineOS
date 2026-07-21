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
            ->assertJsonCount(1, 'data.segments')
            ->assertJsonPath('data.revision', fn (string $revision): bool => $revision !== '');

        $generatedCode = $response->json('data.shift_code');

        self::assertIsString($generatedCode);
        self::assertNotSame('A', $generatedCode);
        self::assertMatchesRegularExpression('/^TUR-\d{8}-\d{4}$/', $generatedCode);

        self::assertDatabaseCount('shifts', 1);
        self::assertDatabaseCount('shift_segments', 1);
        self::assertDatabaseHas('shifts', ['shift_code' => $generatedCode]);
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

    public function test_legacy_shift_endpoint_accepts_operational_payload_with_segments_and_previous_measurement(): void
    {
        $user = $this->userWithPermission('shift.capture.create');
        $this->seedCatalogs();
        ShiftFront::query()->create([
            'code' => 'FR-02',
            'label' => 'Frente Sur',
        ]);
        ShiftCrew::query()->create([
            'code' => 'CREW-SUR',
            'label' => 'Cuadrilla Sur',
        ]);

        $previousShift = \App\Modules\Operations\Models\Shift::query()->create([
            'shift_code' => 'PREV-01',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Supervisor previo',
            'status' => 'closed',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/shifts', [
            'supervisor_name' => 'Saul Garcia',
            'notes' => 'Arranque legado unificado',
            'segments' => [
                ['front_id' => 'FR-01', 'crew_code' => 'CREW-NORTE'],
                ['front_id' => 'FR-02', 'crew_code' => 'CREW-SUR'],
            ],
            'previous_measurement' => [
                'shift_id' => $previousShift->id,
                'front_id' => 'FR-01',
                'crew_code' => 'CREW-NORTE',
                'advance_meters' => 12.5,
                'measured_volume' => 20.1,
                'comments' => 'Relevo heredado',
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.front_id', 'FR-01')
            ->assertJsonCount(2, 'data.segments')
            ->assertJsonPath('data.segments.1.front_id', 'FR-02')
            ->assertJsonPath('data.captured_measurements.0.advance_meters', 12.5);

        self::assertDatabaseHas('shift_segments', [
            'shift_id' => 2,
            'front_id' => 'FR-02',
            'crew_code' => 'CREW-SUR',
        ]);

        self::assertDatabaseHas('advance_measurements', [
            'shift_id' => $previousShift->id,
            'captured_for_shift_id' => 2,
            'front_id' => 'FR-01',
            'advance_meters' => 12.50,
        ]);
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
