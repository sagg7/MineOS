<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SecurityConsoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_console_renders_users_roles_and_permissions(): void
    {
        $permission = Permission::query()->create([
            'name' => 'shift.validation.review',
            'label' => 'Shift Validation Review',
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'reviewer',
            'label' => 'Reviewer',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create([
            'name' => 'Security Lead',
            'email' => 'security@example.test',
            'is_active' => true,
        ]);
        $user->roles()->sync([$role->id]);

        $admin = $this->userWithPermissions(['system.admin']);

        $this->get('/system/security')
            ->assertRedirect('/admin/system/security');

        $this->actingAs($admin)
            ->get('/admin/system/security')
            ->assertOk()
            ->assertSee('Bitácora de accesos')
            ->assertSee('Security Lead')
            ->assertSee('Reviewer')
            ->assertSee('Shift Validation Review');
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function userWithPermissions(array $permissionNames): User
    {
        $role = Role::query()->create([
            'name' => 'security-panel-role',
            'label' => 'Security Panel Role',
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
