@extends('layouts.forge', [
    'pageTitle' => config('app.name', 'Mining ERP') . ' | Seguridad',
    'navigation' => $navigation,
])

@section('content')
    <section class="forge-header">
        <div class="flex flex-col gap-3">
            <span class="forge-eyebrow">Superficie de seguridad</span>
            <h1 class="forge-title">Tablero de seguridad</h1>
            <p class="forge-subtitle">
                Visibilidad de identidades, perfiles y grants actuales para detectar sobrepermisos, cuentas inactivas y modulos sensibles.
            </p>
        </div>
    </section>

    <section class="forge-grid forge-grid--kpis">
        @foreach ($metrics as $metric)
            <x-console.stat-card
                :title="$metric['title']"
                :value="$metric['value']"
                :suffix="$metric['suffix']"
                :meta="$metric['meta']"
                :tone="$metric['tone']"
                :icon="$metric['icon']"
            />
        @endforeach
    </section>

    <section class="forge-grid forge-grid--content">
        <x-console.panel title="Usuarios" subtitle="Cuentas actuales y alcance de roles">
            <div class="forge-table-wrap">
                <table class="forge-table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Estado</th>
                            <th>Roles</th>
                            <th>Permisos</th>
                            <th>Ultima actividad</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td>{{ $user['name'] }}</td>
                                <td>{{ $user['email'] }}</td>
                                <td>
                                    <x-console.status-pill
                                        :tone="$user['is_active'] ? 'success' : 'danger'"
                                        :label="$user['is_active'] ? 'activo' : 'inactivo'"
                                    />
                                </td>
                                <td>{{ implode(', ', $user['roles']) ?: 'Sin roles' }}</td>
                                <td class="forge-mono">{{ $user['permissions_count'] }}</td>
                                <td class="forge-mono">{{ $user['last_activity'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">No hay usuarios disponibles.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-console.panel>

        <x-console.panel title="Roles" subtitle="Paquetes de autorizacion y alcance por usuarios">
            <div class="forge-table-wrap">
                <table class="forge-table">
                    <thead>
                        <tr>
                            <th>Rol</th>
                            <th>Usuarios</th>
                            <th>Permisos</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $role)
                            <tr>
                                <td>{{ $role->label }}</td>
                                <td class="forge-mono">{{ $role->users_count }}</td>
                                <td class="forge-mono">{{ $role->permissions_count }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">No roles available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-console.panel>
    </section>

    <x-console.panel title="Permission matrix" subtitle="Grouped by module for quick audit of operational scope">
        <div class="grid gap-4 md:grid-cols-2">
            @forelse ($permissions as $module => $items)
                <article class="forge-panel">
                    <div class="forge-panel__body">
                        <div class="forge-eyebrow">{{ $module ?: 'general' }}</div>
                        <div class="mt-3 flex flex-col gap-3">
                            @foreach ($items as $permission)
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex flex-col gap-1">
                                        <strong>{{ $permission->label }}</strong>
                                        <span class="forge-sidebar-caption forge-mono">{{ $permission->name }}</span>
                                    </div>
                                    <x-console.status-pill tone="success" label="grant" />
                                </div>
                            @endforeach
                        </div>
                    </div>
                </article>
            @empty
                <p>No permissions available.</p>
            @endforelse
        </div>
    </x-console.panel>
@endsection
