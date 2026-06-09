<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Shared\Support\Web\ForgeNavigation;
use Illuminate\Contracts\View\View;

final class SecurityConsoleController extends Controller
{
    public function __invoke(): View
    {
        $users = User::query()
            ->with(['roles.permissions'])
            ->latest('id')
            ->get()
            ->map(fn (User $user): array => [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'roles' => $user->roles->pluck('label')->all(),
                'permissions_count' => count($user->permissionNames()),
                'last_activity' => $user->last_activity,
            ]);

        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->orderBy('label')
            ->get();

        $permissions = Permission::query()
            ->orderBy('module')
            ->orderBy('label')
            ->get()
            ->groupBy('module');

        return view('system/security/index', [
            'navigation' => ForgeNavigation::primary('system.security.index'),
            'metrics' => [
                [
                    'title' => 'Users',
                    'value' => (string) $users->count(),
                    'suffix' => 'accounts',
                    'meta' => 'identities registered in the system',
                    'tone' => 'success',
                    'icon' => 'badge',
                ],
                [
                    'title' => 'Active users',
                    'value' => (string) $users->where('is_active', true)->count(),
                    'suffix' => 'enabled',
                    'meta' => 'accounts allowed to authenticate',
                    'tone' => 'success',
                    'icon' => 'verified_user',
                ],
                [
                    'title' => 'Roles',
                    'value' => (string) $roles->count(),
                    'suffix' => 'profiles',
                    'meta' => 'authorization bundles linked to users',
                    'tone' => 'success',
                    'icon' => 'shield_person',
                ],
                [
                    'title' => 'Permissions',
                    'value' => (string) Permission::query()->count(),
                    'suffix' => 'grants',
                    'meta' => 'named capabilities resolved through roles',
                    'tone' => 'warning',
                    'icon' => 'key',
                ],
            ],
            'users' => $users,
            'roles' => $roles,
            'permissions' => $permissions,
        ]);
    }
}
