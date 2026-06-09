<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftIncidentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ShiftCaptureWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_web_user_can_capture_production_incident_and_evidence(): void
    {
        Storage::fake();

        ShiftIncidentCategory::query()->create([
            'code' => 'operations',
            'label' => 'Operations',
            'is_sensitive_default' => false,
        ]);

        $user = $this->userWithPermissions([
            'shift.capture.production',
            'shift.capture.incident',
            'shift.capture.evidence',
        ]);

        $shift = Shift::query()->create([
            'shift_code' => 'CAP-WEB-01',
            'front_id' => 'FR-30',
            'crew_name' => 'CREW-CAPTURE',
            'supervisor_name' => 'Mariana Solis',
            'status' => 'open',
        ]);

        $this->actingAs($user)
            ->post(route('operations.shifts.production.store', $shift), [
                'metric_type' => 'volume',
                'quantity' => 88.5,
                'unit' => 'm3',
                'notes' => 'Captura web de produccion.',
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('operations.shifts.incident.store', $shift), [
                'category' => 'operations',
                'description' => 'Incidencia capturada desde web.',
                'is_sensitive' => 0,
            ])
            ->assertRedirect();

        $incidentId = $shift->incidents()->value('id');

        $this->actingAs($user)
            ->post(route('operations.shifts.evidence.store', $shift), [
                'file' => UploadedFile::fake()->image('capture.jpg'),
                'shift_incident_id' => $incidentId,
            ])
            ->assertRedirect();

        self::assertDatabaseHas('shift_productions', [
            'shift_id' => $shift->id,
            'metric_type' => 'volume',
            'unit' => 'm3',
        ]);

        self::assertDatabaseHas('shift_incidents', [
            'shift_id' => $shift->id,
            'category' => 'operations',
        ]);

        self::assertDatabaseHas('shift_evidences', [
            'shift_id' => $shift->id,
            'shift_incident_id' => $incidentId,
            'file_name' => 'capture.jpg',
        ]);
    }

    private function userWithPermissions(array $permissionNames): User
    {
        $permissionIds = collect($permissionNames)
            ->map(fn (string $permissionName) => Permission::query()->create([
                'name' => $permissionName,
                'label' => $permissionName,
                'module' => 'operations',
            ])->id)
            ->all();

        $role = Role::query()->create([
            'name' => 'shift-capture-web-operator',
            'label' => 'Shift Capture Web Operator',
        ]);
        $role->permissions()->sync($permissionIds);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
