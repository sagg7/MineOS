<?php

namespace App\Shared\Support\Web;

use Illuminate\Support\Facades\Lang;

final class ForgeNavigation
{
    /**
     * @return array<int, array{label: string, icon: string, route: string, active: bool}>
     */
    public static function primary(string $activeRoute): array
    {
        $items = [
            ['label' => Lang::get('ui.nav.overview'), 'icon' => 'dashboard', 'route' => 'dashboard.index'],
            ['label' => Lang::get('ui.nav.shift_capture'), 'icon' => 'precision_manufacturing', 'route' => 'operations.shifts.index'],
            ['label' => Lang::get('ui.nav.validation'), 'icon' => 'analytics', 'route' => 'operations.validation.index'],
            ['label' => Lang::get('ui.nav.conflicts'), 'icon' => 'sync_problem', 'route' => 'operations.conflicts.index'],
            ['label' => Lang::get('ui.nav.audit'), 'icon' => 'history', 'route' => 'operations.audit.index'],
            ['label' => Lang::get('ui.nav.catalogs'), 'icon' => 'category', 'route' => 'operations.catalogs.index'],
            ['label' => Lang::get('ui.nav.reporting'), 'icon' => 'monitoring', 'route' => 'reporting.executive.index'],
            ['label' => Lang::get('ui.nav.security'), 'icon' => 'admin_panel_settings', 'route' => 'system.security.index'],
            ['label' => Lang::get('ui.nav.system_logs'), 'icon' => 'terminal', 'route' => 'system.logs.index'],
        ];

        return array_map(
            fn (array $item): array => [...$item, 'active' => $item['route'] === $activeRoute],
            $items,
        );
    }
}
