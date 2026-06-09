<?php

namespace Tests\Feature\Operations;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftEvidence;
use App\Modules\Operations\Models\ShiftIncident;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ShiftEvidenceStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_upload_shift_evidence(): void
    {
        Storage::fake();

        $user = $this->userWithPermission('shift.capture.evidence');
        $shift = Shift::query()->create([
            'shift_code' => 'A',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'open',
        ]);
        $incident = ShiftIncident::query()->create([
            'shift_id' => $shift->id,
            'category' => 'safety',
            'description' => 'Uso de EPP incompleto',
            'is_sensitive' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->post("/api/v1/shifts/{$shift->id}/evidences", [
            'file' => UploadedFile::fake()->create('epp-checklist.pdf', 128, 'application/pdf'),
            'shift_incident_id' => $incident->id,
        ], [
            'Accept' => 'application/json',
        ]);

        $response
            ->assertCreated()
            ->assertJsonCount(1, 'data.evidences')
            ->assertJsonPath('data.evidences.0.file_name', 'epp-checklist.pdf')
            ->assertJsonPath('data.evidences.0.shift_incident_id', $incident->id);

        self::assertDatabaseCount('shift_evidences', 1);
        Storage::assertExists(Shift::query()->first()->evidences()->first()->stored_path);
    }

    public function test_evidence_must_reference_incident_from_same_shift(): void
    {
        Storage::fake();

        $user = $this->userWithPermission('shift.capture.evidence');
        $shift = Shift::query()->create([
            'shift_code' => 'A',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'open',
        ]);
        $otherShift = Shift::query()->create([
            'shift_code' => 'B',
            'front_id' => 'FR-02',
            'crew_name' => 'CREW-SUR',
            'supervisor_name' => 'Ana Perez',
            'status' => 'open',
        ]);
        $incident = ShiftIncident::query()->create([
            'shift_id' => $otherShift->id,
            'category' => 'safety',
            'description' => 'Incidencia ajena',
            'is_sensitive' => false,
        ]);

        Sanctum::actingAs($user);

        $this->post("/api/v1/shifts/{$shift->id}/evidences", [
            'file' => UploadedFile::fake()->create('evidence.txt', 8, 'text/plain'),
            'shift_incident_id' => $incident->id,
        ], [
            'Accept' => 'application/json',
        ])->assertUnprocessable();
    }

    public function test_authorized_user_can_download_and_relink_evidence(): void
    {
        Storage::fake();

        $user = $this->userWithPermission('shift.capture.evidence');
        $shift = Shift::query()->create([
            'shift_code' => 'A',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'open',
        ]);
        $incident = ShiftIncident::query()->create([
            'shift_id' => $shift->id,
            'category' => 'safety',
            'description' => 'Uso de EPP incompleto',
            'is_sensitive' => true,
        ]);

        Storage::put('shift-evidences/api/evidence.txt', 'hello');

        $evidence = ShiftEvidence::query()->create([
            'shift_id' => $shift->id,
            'shift_incident_id' => null,
            'file_name' => 'evidence.txt',
            'stored_path' => 'shift-evidences/api/evidence.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 5,
        ]);

        Sanctum::actingAs($user);

        $this->get("/api/v1/shifts/{$shift->id}/evidences/{$evidence->id}/download")
            ->assertOk();

        $this->putJson("/api/v1/shifts/{$shift->id}/evidences/{$evidence->id}", [
            'shift_incident_id' => $incident->id,
        ])->assertOk()
            ->assertJsonPath('data.evidences.0.shift_incident_id', $incident->id);
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'operations-evidence-writer',
            'label' => 'Operations Evidence Writer',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
