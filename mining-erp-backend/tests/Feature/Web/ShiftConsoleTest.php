<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ShiftConsoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_shift_console_is_available_when_empty(): void
    {
        $user = $this->userWithPermissions(['shift.capture.view']);

        $this->get('/operations/shifts')
            ->assertRedirect('/admin/shifts');

        $response = $this->actingAs($user)->get('/admin/shifts');

        $response
            ->assertOk()
            ->assertSee('Shifts');
    }

    public function test_shift_console_renders_shift_rows(): void
    {
        Shift::query()->create([
            'shift_code' => 'A-140',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Saul Garcia',
            'status' => 'open',
        ]);

        $response = $this->actingAs($this->userWithPermissions(['shift.capture.view']))->get('/admin/shifts');

        $response
            ->assertOk()
            ->assertSee('A-140')
            ->assertSee('FR-01')
            ->assertSee('Saul Garcia');
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function userWithPermissions(array $permissionNames): User
    {
        $role = Role::query()->create([
            'name' => 'shift-panel-role',
            'label' => 'Shift Panel Role',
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
