<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Shared\Support\Web\ForgeNavigation;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $kpis = [
            [
                'title' => 'Authenticated roles',
                'value' => '3',
                'suffix' => 'profiles',
                'meta' => 'admin / supervisor / operator',
                'tone' => 'success',
                'icon' => 'verified_user',
            ],
            [
                'title' => 'Shift capture flow',
                'value' => '4',
                'suffix' => 'steps',
                'meta' => 'open, incident, evidence, close',
                'tone' => 'success',
                'icon' => 'checklist',
            ],
            [
                'title' => 'Production endpoint',
                'value' => '1',
                'suffix' => 'new',
                'meta' => 'capture production already wired',
                'tone' => 'warning',
                'icon' => 'bar_chart',
            ],
            [
                'title' => 'Api health',
                'value' => '99.9',
                'suffix' => '%',
                'meta' => 'sanctum auth and tests online',
                'tone' => 'success',
                'icon' => 'monitor_heart',
            ],
        ];

        $validationBars = [
            ['sector' => 'Alpha', 'reported' => 86, 'validated' => 83, 'flagged' => false],
            ['sector' => 'Bravo', 'reported' => 72, 'validated' => 70, 'flagged' => false],
            ['sector' => 'Charlie', 'reported' => 80, 'validated' => 74, 'flagged' => false],
            ['sector' => 'Delta', 'reported' => 68, 'validated' => 41, 'flagged' => true],
            ['sector' => 'Echo', 'reported' => 91, 'validated' => 88, 'flagged' => false],
        ];

        $systemHealth = [
            ['label' => 'Auth + Sanctum', 'detail' => 'token issue and current user', 'state' => 'healthy'],
            ['label' => 'Shift catalogs', 'detail' => 'fronts, crews, categories', 'state' => 'healthy'],
            ['label' => 'Validation gap', 'detail' => 'needs web workflow alignment', 'state' => 'watch'],
            ['label' => 'Offline-first sync', 'detail' => 'mobile-first, backend pending', 'state' => 'watch'],
        ];

        $operators = [
            [
                'timestamp' => '2026-04-22 07:08',
                'module' => 'shift.store',
                'actor' => 'supervisor.alpha',
                'status' => 'validated',
                'variance' => '+0.00',
            ],
            [
                'timestamp' => '2026-04-22 08:14',
                'module' => 'shift.production.store',
                'actor' => 'operator.delta',
                'status' => 'watch',
                'variance' => '+7.15',
            ],
            [
                'timestamp' => '2026-04-22 08:42',
                'module' => 'shift.evidence.store',
                'actor' => 'operator.charlie',
                'status' => 'validated',
                'variance' => '+0.02',
            ],
            [
                'timestamp' => '2026-04-22 09:05',
                'module' => 'shift.close',
                'actor' => 'supervisor.bravo',
                'status' => 'standby',
                'variance' => '-0.05',
            ],
        ];

        $surfaceModules = [
            [
                'title' => 'API surface',
                'copy' => 'Laravel ya concentra autenticacion, permisos y captura de turnos mediante rutas versionadas y pruebas feature.',
            ],
            [
                'title' => 'Operational cadence',
                'copy' => 'La web necesita verse como consola de mando: jerarquia fuerte, tablas escaneables y acciones pocas pero claras.',
            ],
            [
                'title' => 'Maintainable frontend',
                'copy' => 'La implementacion queda en Blade + componentes + tokens CSS, lista para crecer a paneles reales sin duplicacion.',
            ],
        ];

        $navigation = ForgeNavigation::primary('dashboard.index');

        return view('dashboard/index', compact(
            'navigation',
            'kpis',
            'validationBars',
            'systemHealth',
            'operators',
            'surfaceModules',
        ));
    }
}
