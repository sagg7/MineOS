<x-filament-panels::page>
    @php($metrics = $this->getMetrics())

    <div class="mineos-page">
        <section class="mineos-hero">
            <div>
                <div class="mineos-kicker">{{ __('panel.security.kicker') }}</div>
                <h2 class="mineos-title">{{ __('panel.security.title') }}</h2>
                <p class="mineos-copy">{{ __('panel.security.description') }}</p>
            </div>
            <div class="mineos-meta">
                <div class="mineos-meta-chip"><strong>{{ $metrics['active_users'] }}</strong> {{ __('panel.security.meta_active_identities') }}</div>
                <div class="mineos-meta-chip"><strong>{{ $metrics['roles'] }}</strong> {{ __('panel.security.meta_role_bundles') }}</div>
                <div class="mineos-meta-chip"><strong>{{ $metrics['permissions'] }}</strong> {{ __('panel.security.meta_named_permissions') }}</div>
            </div>
        </section>

        <section class="mineos-metrics">
            <article class="mineos-metric mineos-metric-info">
                <div class="mineos-metric-label">{{ __('panel.security.metrics.users.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['users'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.security.metrics.users.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-success">
                <div class="mineos-metric-label">{{ __('panel.security.metrics.active_users.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['active_users'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.security.metrics.active_users.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-warning">
                <div class="mineos-metric-label">{{ __('panel.security.metrics.roles.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['roles'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.security.metrics.roles.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-danger">
                <div class="mineos-metric-label">{{ __('panel.security.metrics.permissions.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['permissions'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.security.metrics.permissions.copy') }}</div>
            </article>
        </section>

        <section class="mineos-grid-2">
            <article class="mineos-surface">
                <div class="mineos-section">
                    <div class="mineos-section-header">
                        <div>
                            <h3 class="mineos-section-title">{{ __('panel.security.users_table.title') }}</h3>
                            <p class="mineos-section-copy">{{ __('panel.security.users_table.copy') }}</p>
                        </div>
                    </div>

                    <div class="mineos-table-wrap">
                        <table class="mineos-table">
                            <thead>
                                <tr>
                                    <th>{{ __('panel.security.users_table.identity') }}</th>
                                    <th>{{ __('panel.security.users_table.roles') }}</th>
                                    <th>{{ __('panel.security.users_table.permission_load') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->getUsers() as $user)
                                    <tr>
                                        <td>
                                            <div class="mineos-row-title">{{ $user['name'] }}</div>
                                            <div class="mineos-row-meta">{{ $user['email'] }}</div>
                                            <div class="mineos-row-meta">
                                                @if ($user['is_active'])
                                                    <span class="mineos-badge mineos-badge-success">{{ __('panel.common.active') }}</span>
                                                @else
                                                    <span class="mineos-badge mineos-badge-danger">{{ __('panel.common.inactive') }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>{{ implode(', ', $user['roles']) ?: __('panel.security.users_table.no_roles') }}</td>
                                        <td>
                                            <div class="mineos-row-title">{{ $user['permissions_count'] }}</div>
                                            <div class="mineos-row-meta">{{ __('panel.security.users_table.resolved_permissions') }}</div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </article>

            <article class="mineos-surface">
                <div class="mineos-section">
                    <div class="mineos-section-header">
                        <div>
                            <h3 class="mineos-section-title">{{ __('panel.security.roles_table.title') }}</h3>
                            <p class="mineos-section-copy">{{ __('panel.security.roles_table.copy') }}</p>
                        </div>
                    </div>

                    <div class="mineos-table-wrap">
                        <table class="mineos-table">
                            <thead>
                                <tr>
                                    <th>{{ __('panel.security.roles_table.role') }}</th>
                                    <th>{{ __('panel.security.roles_table.users') }}</th>
                                    <th>{{ __('panel.security.roles_table.permissions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->getRoles() as $role)
                                    <tr>
                                        <td><div class="mineos-row-title">{{ $role['label'] }}</div></td>
                                        <td>{{ $role['users_count'] }}</td>
                                        <td>{{ $role['permissions_count'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </article>
        </section>

        <section class="mineos-surface">
            <div class="mineos-section">
                <div class="mineos-section-header">
                    <div>
                        <h3 class="mineos-section-title">{{ __('panel.security.permissions_by_module.title') }}</h3>
                        <p class="mineos-section-copy">{{ __('panel.security.permissions_by_module.copy') }}</p>
                    </div>
                </div>

                <div class="mineos-module-grid">
                    @foreach ($this->getPermissions() as $module => $permissions)
                        <details class="mineos-module-card">
                            <summary>
                                <h4>{{ $module }}</h4>
                                <span class="mineos-module-count">{{ count($permissions) }}</span>
                            </summary>
                            <div class="mineos-permission-list">
                                @foreach ($permissions as $permission)
                                    <div class="mineos-permission-item">
                                        <strong>{{ $permission['label'] }}</strong>
                                        <span>{{ $permission['name'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</x-filament-panels::page>
