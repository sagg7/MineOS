<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class SystemLogConsoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_log_console_renders_empty_state_when_log_file_is_missing(): void
    {
        File::delete(storage_path('logs/laravel.log'));

        $user = $this->userWithPermissions(['system.admin']);

        $this->get('/system/logs')
            ->assertRedirect('/admin/system/logs');

        $this->actingAs($user)
            ->get('/admin/system/logs')
            ->assertOk()
            ->assertSee('Tablero de Logs del Sistema')
            ->assertSee('Todavía no hay entradas parseadas del log.');
    }

    public function test_system_log_console_parses_recent_log_entries(): void
    {
        File::ensureDirectoryExists(storage_path('logs'));
        File::put(
            storage_path('logs/laravel.log'),
            "[2026-04-22 10:10:00] local.INFO: operations.shift_created {\"shift_id\":7}\n".
            "[2026-04-22 10:15:00] local.INFO: auth.login_succeeded {\"email\":\"ops@example.test\"}\n"
        );

        $this->actingAs($this->userWithPermissions(['system.admin']))
            ->get('/admin/system/logs')
            ->assertOk()
            ->assertSee('operations.shift_created')
            ->assertSee('auth.login_succeeded')
            ->assertSee('ops@example.test');
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function userWithPermissions(array $permissionNames): User
    {
        $role = Role::query()->create([
            'name' => 'logs-panel-role',
            'label' => 'Logs Panel Role',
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
