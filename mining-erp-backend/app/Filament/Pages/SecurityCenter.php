<?php

namespace App\Filament\Pages;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class SecurityCenter extends Page
{
    protected string $view = 'filament.pages.security-center';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'system/security';

    public function getUsers(): array
    {
        return User::query()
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
            ])
            ->all();
    }

    public function getRoles(): array
    {
        return Role::query()
            ->withCount(['users', 'permissions'])
            ->orderBy('label')
            ->get()
            ->map(fn (Role $role): array => [
                'label' => $role->label,
                'users_count' => $role->users_count,
                'permissions_count' => $role->permissions_count,
            ])
            ->all();
    }

    public function getPermissions(): array
    {
        return Permission::query()
            ->orderBy('module')
            ->orderBy('label')
            ->get()
            ->groupBy('module')
            ->map(fn ($group) => $group->map(fn (Permission $permission): array => [
                'label' => $permission->label,
                'name' => $permission->name,
            ])->all())
            ->all();
    }

    public function getMetrics(): array
    {
        $users = collect($this->getUsers());
        $roles = collect($this->getRoles());

        return [
            'users' => $users->count(),
            'active_users' => $users->where('is_active', true)->count(),
            'roles' => $roles->count(),
            'permissions' => Permission::query()->count(),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('system.security.view')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.security.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.system');
    }

    public function getTitle(): string|Htmlable
    {
        return __('panel.security.title');
    }
}
