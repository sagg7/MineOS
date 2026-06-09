<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftEvidence;
use App\Modules\Operations\Models\ShiftIncident;
use App\Modules\Operations\Models\ShiftProduction;
use App\Modules\Operations\Models\ShiftValidation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ShiftDetailWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_shift_detail_renders_operational_context(): void
    {
        $user = $this->userWithPermission('shift.capture.view');
        $shift = Shift::query()->create([
            'shift_code' => 'DETAIL-01',
            'front_id' => 'FR-20',
            'crew_name' => 'CREW-DETAIL',
            'supervisor_name' => 'Pablo Ruiz',
            'status' => 'closed',
            'notes' => 'Turno con informacion completa.',
            'closed_at' => now(),
        ]);

        $incident = ShiftIncident::query()->create([
            'shift_id' => $shift->id,
            'category' => 'operations',
            'description' => 'Desviacion menor documentada',
            'is_sensitive' => false,
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'volume',
            'quantity' => 30,
            'unit' => 'm3',
            'notes' => 'Registro de prueba',
        ]);

        ShiftEvidence::query()->create([
            'shift_id' => $shift->id,
            'shift_incident_id' => $incident->id,
            'file_name' => 'evidence.jpg',
            'stored_path' => 'shift-evidences/detail/evidence.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 4096,
        ]);

        ShiftValidation::query()->create([
            'shift_id' => $shift->id,
            'decision' => 'approved',
            'notes' => 'Validado en sitio.',
        ]);

        $this->get(route('operations.shifts.show', $shift))
            ->assertRedirect("/admin/shifts/{$shift->getKey()}");

        $this->actingAs($user)
            ->get("/admin/shifts/{$shift->getKey()}")
            ->assertOk()
            ->assertSee('DETAIL-01')
            ->assertSee('FR-20')
            ->assertSee('Pablo Ruiz')
            ->assertSee('Registro de prueba')
            ->assertSee('Desviacion menor documentada')
            ->assertSee('evidence.jpg')
            ->assertSee('Validado en sitio.');
    }

    public function test_shift_detail_shows_review_form_for_authorized_web_user(): void
    {
        $user = $this->userWithPermission('shift.capture.view');
        $shift = Shift::query()->create([
            'shift_code' => 'DETAIL-02',
            'front_id' => 'FR-21',
            'crew_name' => 'CREW-DETAIL-2',
            'supervisor_name' => 'Sara Luna',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'advance',
            'quantity' => 12,
            'unit' => 'meters',
        ]);

        $this->actingAs($user)
            ->get("/admin/shifts/{$shift->getKey()}")
            ->assertOk()
            ->assertSee('Review')
            ->assertSee('Pending');
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'shift-detail-reviewer',
            'label' => 'Shift Detail Reviewer',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
