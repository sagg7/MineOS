<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\OperationalEvent;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AuditConsoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_console_renders_empty_state_when_no_structured_events_exist(): void
    {
        $user = $this->userWithPermissions(['system.admin']);

        $this->get('/operations/audit')
            ->assertRedirect('/admin/system/audit');

        $this->actingAs($user)
            ->get('/admin/system/audit')
            ->assertOk()
            ->assertSee('Bitácora de Auditoría')
            ->assertSee('No hay entradas de auditoría para el filtro actual.');
    }

    public function test_audit_console_reads_auth_and_operations_entries_from_structured_store(): void
    {
        OperationalEvent::query()->create([
            'event' => 'auth.login_succeeded',
            'module' => 'auth',
            'level' => 'INFO',
            'actor' => 'ops@mineos.test',
            'message' => 'auth.login_succeeded',
            'context' => ['user_id' => 1, 'email' => 'ops@mineos.test', 'ip' => '127.0.0.1'],
            'occurred_at' => '2026-04-23 07:58:00',
        ]);
        OperationalEvent::query()->create([
            'event' => 'operations.shift_created',
            'module' => 'operations',
            'level' => 'INFO',
            'actor' => '1',
            'message' => 'operations.shift_created',
            'context' => ['shift_id' => 7, 'created_by' => 1, 'front_id' => 'FR-01'],
            'occurred_at' => '2026-04-23 08:05:00',
        ]);

        $this->actingAs($this->userWithPermissions(['system.admin']))
            ->get('/admin/system/audit')
            ->assertOk()
            ->assertSee('auth.login_succeeded')
            ->assertSee('operations.shift_created')
            ->assertSee('ops@mineos.test')
            ->assertSee('operations');
    }

    public function test_audit_console_filters_by_module_event_user_and_date(): void
    {
        OperationalEvent::query()->create([
            'event' => 'auth.login_succeeded',
            'module' => 'auth',
            'level' => 'INFO',
            'actor' => 'ops@mineos.test',
            'message' => 'auth.login_succeeded',
            'context' => ['user_id' => 1, 'email' => 'ops@mineos.test', 'ip' => '127.0.0.1'],
            'occurred_at' => '2026-04-22 07:58:00',
        ]);
        OperationalEvent::query()->create([
            'event' => 'operations.shift_created',
            'module' => 'operations',
            'level' => 'INFO',
            'actor' => '1',
            'message' => 'operations.shift_created',
            'context' => ['shift_id' => 7, 'created_by' => 1, 'front_id' => 'FR-01'],
            'occurred_at' => '2026-04-23 08:05:00',
        ]);
        OperationalEvent::query()->create([
            'event' => 'operations.shift_sync_conflict',
            'module' => 'operations',
            'level' => 'WARNING',
            'actor' => '9',
            'message' => 'stale',
            'context' => ['operation_type' => 'production', 'shift_id' => 7, 'shift_code' => 'A-302', 'created_by' => 9, 'message' => 'stale'],
            'occurred_at' => '2026-04-23 08:09:00',
        ]);

        $this->actingAs($this->userWithPermissions(['system.admin']))
            ->get('/admin/system/audit?module=operations&event=operations.shift_sync_conflict&user=9&date_from=2026-04-23&date_to=2026-04-23')
            ->assertOk()
            ->assertSee('operations.shift_sync_conflict')
            ->assertSee('A-302')
            ->assertSee('stale')
            ->assertDontSee('ops@mineos.test')
            ->assertDontSee('FR-01');
    }

    public function test_audit_console_uses_structured_operational_event_ledger(): void
    {
        OperationalEvent::query()->create([
            'event' => 'operations.shift_created',
            'module' => 'operations',
            'level' => 'INFO',
            'actor' => '1',
            'message' => 'operations.shift_created',
            'context' => ['shift_id' => 7, 'created_by' => 1, 'front_id' => 'FR-01'],
            'occurred_at' => '2026-04-24 08:05:00',
        ]);

        $this->actingAs($this->userWithPermissions(['system.admin']))
            ->get('/admin/system/audit')
            ->assertOk()
            ->assertSee('operations.shift_created')
            ->assertSee('FR-01')
            ->assertSee('operational_events');
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function userWithPermissions(array $permissionNames): User
    {
        $role = Role::query()->create([
            'name' => 'audit-panel-role',
            'label' => 'Audit Panel Role',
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
