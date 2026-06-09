<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User as AuthUser;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftEvidence;
use App\Modules\Operations\Models\ShiftIncident;
use App\Modules\Operations\Models\ShiftProduction;
use App\Modules\Operations\Models\ShiftValidation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ValidationConsoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_console_is_available_when_empty(): void
    {
        $user = $this->userWithPermissions(['shift.validation.review']);

        $this->get('/operations/validation')
            ->assertRedirect('/admin/operations/validation');

        $response = $this->actingAs($user)->get('/admin/operations/validation');

        $response->assertOk();

        $content = $response->getContent();

        $this->assertIsString($content);
        $this->assertTrue(
            str_contains($content, 'Estado de revision') || str_contains($content, 'Review state'),
        );
    }

    public function test_validation_console_renders_derived_states(): void
    {
        $readyShift = Shift::query()->create([
            'shift_code' => 'VAL-01',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $readyShift->id,
            'metric_type' => 'volume',
            'quantity' => 42.5,
            'unit' => 'm3',
        ]);

        $attentionShift = Shift::query()->create([
            'shift_code' => 'VAL-02',
            'front_id' => 'FR-02',
            'crew_name' => 'CREW-SUR',
            'supervisor_name' => 'Ana Perez',
            'status' => 'open',
        ]);

        $incident = ShiftIncident::query()->create([
            'shift_id' => $attentionShift->id,
            'category' => 'security',
            'description' => 'Revision pendiente',
            'is_sensitive' => false,
        ]);

        ShiftEvidence::query()->create([
            'shift_id' => $readyShift->id,
            'shift_incident_id' => null,
            'file_name' => 'bitacora.pdf',
            'stored_path' => 'shift-evidences/1/bitacora.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
        ]);

        $response = $this->actingAs($this->userWithPermissions(['shift.validation.review']))->get('/admin/operations/validation');

        $response
            ->assertOk()
            ->assertSee('VAL-01')
            ->assertSee('Listo')
            ->assertSee('VAL-02')
            ->assertSee('Atencion')
            ->assertSee('falta captura de produccion');
    }

    public function test_validation_console_renders_persisted_review_metadata(): void
    {
        $reviewer = AuthUser::factory()->create(['name' => 'Validation Lead']);
        $shift = Shift::query()->create([
            'shift_code' => 'VAL-REVIEW',
            'front_id' => 'FR-05',
            'crew_name' => 'CREW-TRES',
            'supervisor_name' => 'Julia Mena',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'volume',
            'quantity' => 50,
            'unit' => 'm3',
        ]);

        ShiftValidation::query()->create([
            'shift_id' => $shift->id,
            'decision' => 'approved',
            'notes' => 'Cierre documental conforme.',
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        $response = $this->actingAs($this->userWithPermissions(['shift.validation.review']))->get('/admin/operations/validation');

        $response
            ->assertOk()
            ->assertSee('VAL-REVIEW')
            ->assertSee('Aprobado')
            ->assertSee('Validation Lead')
            ->assertSee('Cierre documental conforme.');
    }

    public function test_validation_console_can_filter_attention_rows(): void
    {
        $readyShift = Shift::query()->create([
            'shift_code' => 'VAL-03',
            'front_id' => 'FR-03',
            'crew_name' => 'CREW-UNO',
            'supervisor_name' => 'Mario Soto',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $readyShift->id,
            'metric_type' => 'advance',
            'quantity' => 10,
            'unit' => 'meters',
        ]);

        $attentionShift = Shift::query()->create([
            'shift_code' => 'VAL-04',
            'front_id' => 'FR-04',
            'crew_name' => 'CREW-DOS',
            'supervisor_name' => 'Lucia Nava',
            'status' => 'open',
        ]);

        ShiftIncident::query()->create([
            'shift_id' => $attentionShift->id,
            'category' => 'safety',
            'description' => 'Falta evidencia',
            'is_sensitive' => false,
        ]);

        $response = $this->actingAs($this->userWithPermissions(['shift.validation.review']))->get('/admin/operations/validation?state=attention');

        $response
            ->assertOk()
            ->assertSee('VAL-04')
            ->assertDontSee('VAL-03');
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function userWithPermissions(array $permissionNames): AuthUser
    {
        $role = Role::query()->create([
            'name' => 'validation-panel-role',
            'label' => 'Validation Panel Role',
        ]);

        $permissions = collect($permissionNames)->map(
            fn (string $permissionName) => Permission::query()->create([
                'name' => $permissionName,
                'label' => $permissionName,
                'module' => 'operations',
            ]),
        );

        $role->permissions()->sync($permissions->pluck('id')->all());

        $user = AuthUser::factory()->create([
            'is_active' => true,
        ]);
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
