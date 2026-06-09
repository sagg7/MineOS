<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftEvidence;
use App\Modules\Operations\Models\ShiftIncident;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ShiftEvidenceWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_web_user_can_download_and_relink_evidence(): void
    {
        Storage::fake();

        $user = $this->userWithPermission('shift.capture.evidence');
        $shift = Shift::query()->create([
            'shift_code' => 'WEB-EVI-01',
            'front_id' => 'FR-11',
            'crew_name' => 'CREW-WEB',
            'supervisor_name' => 'Laura Diaz',
            'status' => 'open',
        ]);
        $incident = ShiftIncident::query()->create([
            'shift_id' => $shift->id,
            'category' => 'safety',
            'description' => 'Incidencia uno',
            'is_sensitive' => false,
        ]);

        Storage::put('shift-evidences/web/evidence.txt', 'hello');

        $evidence = ShiftEvidence::query()->create([
            'shift_id' => $shift->id,
            'shift_incident_id' => null,
            'file_name' => 'evidence.txt',
            'stored_path' => 'shift-evidences/web/evidence.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 5,
        ]);

        $this->actingAs($user)
            ->get(route('operations.shifts.evidence.download', [$shift, $evidence]))
            ->assertOk();

        $this->actingAs($user)
            ->put(route('operations.shifts.evidence.update', [$shift, $evidence]), [
                'shift_incident_id' => $incident->id,
            ])
            ->assertRedirect();

        self::assertDatabaseHas('shift_evidences', [
            'id' => $evidence->id,
            'shift_incident_id' => $incident->id,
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
            'name' => 'shift-evidence-web-operator',
            'label' => 'Shift Evidence Web Operator',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
