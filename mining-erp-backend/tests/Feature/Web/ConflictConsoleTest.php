<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\OperationalEvent;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ConflictConsoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_conflict_console_renders_empty_state_when_no_conflicts_are_recorded(): void
    {
        $user = $this->userWithPermissions(['system.admin']);

        $this->get('/operations/conflicts')
            ->assertRedirect('/admin/operations/conflicts');

        $this->actingAs($user)
            ->get('/admin/operations/conflicts')
            ->assertOk();

        $content = $this->actingAs($user)
            ->get('/admin/operations/conflicts')
            ->getContent();

        $this->assertIsString($content);
        $this->assertTrue(
            str_contains($content, 'Monitor de Conflictos') || str_contains($content, 'Conflict monitor'),
        );
        $this->assertTrue(
            str_contains($content, 'Todavía no hay conflictos de sincronización registrados.')
                || str_contains($content, 'No shift sync conflicts recorded yet.'),
        );
    }

    public function test_conflict_console_reads_recent_shift_sync_conflicts_from_structured_store(): void
    {
        OperationalEvent::query()->create([
            'event' => 'operations.shift_sync_conflict',
            'module' => 'operations',
            'level' => 'WARNING',
            'actor' => '7',
            'message' => 'El turno cambio en servidor antes de aplicar la operación.',
            'context' => [
                'operation_type' => 'production',
                'shift_id' => 7,
                'shift_code' => 'A-302',
                'client_revision' => '2026-04-23T07:55:00Z',
                'current_revision' => '2026-04-23T07:59:00Z',
                'message' => 'El turno cambio en servidor antes de aplicar la operación.',
            ],
            'occurred_at' => '2026-04-23 08:00:00',
        ]);
        OperationalEvent::query()->create([
            'event' => 'operations.shift_sync_conflict',
            'module' => 'operations',
            'level' => 'WARNING',
            'actor' => '9',
            'message' => 'La revision quedo obsoleta.',
            'context' => [
                'operation_type' => 'validation',
                'shift_id' => 9,
                'shift_code' => 'B-144',
                'client_revision' => '2026-04-23T08:00:00Z',
                'current_revision' => '2026-04-23T08:01:00Z',
                'message' => 'La revision quedo obsoleta.',
            ],
            'occurred_at' => '2026-04-23 08:02:00',
        ]);

        $this->actingAs($this->userWithPermissions(['system.admin']))
            ->get('/admin/operations/conflicts')
            ->assertOk()
            ->assertSee('A-302')
            ->assertSee('B-144')
            ->assertSee('Producción')
            ->assertSee('Validación')
            ->assertSee('El turno cambio en servidor antes de aplicar la operación.');
    }

    public function test_conflict_console_uses_structured_operational_event_ledger(): void
    {
        OperationalEvent::query()->create([
            'event' => 'operations.shift_sync_conflict',
            'module' => 'operations',
            'level' => 'WARNING',
            'actor' => '7',
            'message' => 'El turno cambio en servidor antes de cerrar.',
            'context' => [
                'operation_type' => 'close',
                'shift_id' => 7,
                'shift_code' => 'A-302',
                'client_revision' => '2026-04-24T07:55:00Z',
                'current_revision' => '2026-04-24T07:59:00Z',
                'message' => 'El turno cambio en servidor antes de cerrar.',
            ],
            'occurred_at' => '2026-04-24 08:00:00',
        ]);

        $this->actingAs($this->userWithPermissions(['system.admin']))
            ->get('/admin/operations/conflicts')
            ->assertOk()
            ->assertSee('A-302')
            ->assertSee('Cierre')
            ->assertSee('operational_events');
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function userWithPermissions(array $permissionNames): User
    {
        $role = Role::query()->create([
            'name' => 'conflict-panel-role',
            'label' => 'Conflict Panel Role',
        ]);

        $permissions = collect($permissionNames)->map(
            fn (string $permissionName) => Permission::query()->create([
                'name' => $permissionName,
                'label' => $permissionName,
                'module' => 'system',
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
