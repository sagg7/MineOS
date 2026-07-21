<?php

namespace Tests\Feature\Qa\Concerns;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;

/**
 * Shared helpers for the QA audit suite.
 *
 * These helpers build synthetic actors and shifts so every QA scenario can be
 * reproduced end to end (UI + API + DB) with a single `php artisan test` run.
 */
trait BuildsQaActors
{
    /**
     * @param  list<string>  $permissionNames
     */
    protected function actorWithPermissions(array $permissionNames, array $attributes = []): User
    {
        $role = Role::query()->create([
            'name' => 'qa-role-'.str()->random(8),
            'label' => 'QA role',
        ]);

        $permissions = collect($permissionNames)->map(
            fn (string $permissionName): Permission => Permission::query()->firstOrCreate(
                ['name' => $permissionName],
                ['label' => $permissionName, 'module' => 'qa'],
            ),
        );

        $role->permissions()->sync($permissions->pluck('id')->all());

        $user = User::factory()->create([
            'is_active' => true,
            ...$attributes,
        ]);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    protected function openShift(array $overrides = []): Shift
    {
        return Shift::query()->create([
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Supervisor QA',
            'status' => 'open',
            ...$overrides,
        ]);
    }
}
