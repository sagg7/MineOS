<?php

namespace Tests\Feature\Auth;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class PermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_can_access_admin_route(): void
    {
        $permission = Permission::query()->create([
            'name' => 'system.admin',
            'label' => 'Administracion global',
            'module' => 'system',
        ]);
        $role = Role::query()->create([
            'name' => 'admin',
            'label' => 'Administrador',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/ping')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'scope' => 'admin',
            ]);
    }

    public function test_user_without_permission_receives_forbidden(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/ping')->assertForbidden();
    }
}
