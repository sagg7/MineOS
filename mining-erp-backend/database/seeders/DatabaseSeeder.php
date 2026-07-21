<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use App\Modules\Operations\Models\ShiftIncidentCategory;
use App\Modules\Payments\Models\PayrollRateRule;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $permissions = collect([
            ['name' => 'system.admin', 'label' => 'Administracion global', 'module' => 'system'],
            ['name' => 'users.view', 'label' => 'Ver usuarios', 'module' => 'system'],
            ['name' => 'users.create', 'label' => 'Crear usuarios', 'module' => 'system'],
            ['name' => 'users.update', 'label' => 'Editar usuarios', 'module' => 'system'],
            ['name' => 'users.delete', 'label' => 'Eliminar usuarios', 'module' => 'system'],
            ['name' => 'roles.view', 'label' => 'Ver roles', 'module' => 'system'],
            ['name' => 'roles.create', 'label' => 'Crear roles', 'module' => 'system'],
            ['name' => 'roles.update', 'label' => 'Editar roles', 'module' => 'system'],
            ['name' => 'roles.delete', 'label' => 'Eliminar roles', 'module' => 'system'],
            ['name' => 'permissions.view', 'label' => 'Ver permisos', 'module' => 'system'],
            ['name' => 'permissions.create', 'label' => 'Crear permisos', 'module' => 'system'],
            ['name' => 'permissions.update', 'label' => 'Editar permisos', 'module' => 'system'],
            ['name' => 'permissions.delete', 'label' => 'Eliminar permisos', 'module' => 'system'],
            ['name' => 'system.audit.view', 'label' => 'Ver auditoria', 'module' => 'system'],
            ['name' => 'system.logs.view', 'label' => 'Ver logs del sistema', 'module' => 'system'],
            ['name' => 'system.security.view', 'label' => 'Ver centro de seguridad', 'module' => 'system'],
            ['name' => 'reporting.operations.view', 'label' => 'Ver reporte operativo', 'module' => 'reporting'],
            ['name' => 'reporting.payments.view', 'label' => 'Ver reporte de pre-nomina', 'module' => 'reporting'],
            ['name' => 'reporting.supply_chain.view', 'label' => 'Ver reporte de abasto', 'module' => 'reporting'],
            ['name' => 'reporting.compliance.view', 'label' => 'Ver reporte de cumplimiento', 'module' => 'reporting'],
            ['name' => 'operations.validation.view', 'label' => 'Ver tablero de validacion', 'module' => 'operations'],
            ['name' => 'operations.conflicts.view', 'label' => 'Ver monitor de conflictos', 'module' => 'operations'],
            ['name' => 'operations.action_center.view', 'label' => 'Ver centro de accion', 'module' => 'operations'],
            ['name' => 'shifts.view', 'label' => 'Ver turnos', 'module' => 'operations'],
            ['name' => 'shifts.create', 'label' => 'Crear turnos', 'module' => 'operations'],
            ['name' => 'shifts.update', 'label' => 'Editar turnos', 'module' => 'operations'],
            ['name' => 'shifts.delete', 'label' => 'Eliminar turnos', 'module' => 'operations'],
            ['name' => 'productions.view', 'label' => 'Ver producciones', 'module' => 'operations'],
            ['name' => 'productions.create', 'label' => 'Crear producciones', 'module' => 'operations'],
            ['name' => 'productions.update', 'label' => 'Editar producciones', 'module' => 'operations'],
            ['name' => 'productions.delete', 'label' => 'Eliminar producciones', 'module' => 'operations'],
            ['name' => 'incidents.view', 'label' => 'Ver incidencias', 'module' => 'operations'],
            ['name' => 'incidents.create', 'label' => 'Crear incidencias', 'module' => 'operations'],
            ['name' => 'incidents.update', 'label' => 'Editar incidencias', 'module' => 'operations'],
            ['name' => 'incidents.delete', 'label' => 'Eliminar incidencias', 'module' => 'operations'],
            ['name' => 'evidences.view', 'label' => 'Ver evidencias', 'module' => 'operations'],
            ['name' => 'evidences.create', 'label' => 'Crear evidencias', 'module' => 'operations'],
            ['name' => 'evidences.update', 'label' => 'Editar evidencias', 'module' => 'operations'],
            ['name' => 'evidences.delete', 'label' => 'Eliminar evidencias', 'module' => 'operations'],
            ['name' => 'validations.view', 'label' => 'Ver validaciones', 'module' => 'operations'],
            ['name' => 'validations.create', 'label' => 'Crear validaciones', 'module' => 'operations'],
            ['name' => 'validations.update', 'label' => 'Editar validaciones', 'module' => 'operations'],
            ['name' => 'validations.delete', 'label' => 'Eliminar validaciones', 'module' => 'operations'],
            ['name' => 'shift_segments.view', 'label' => 'Ver segmentos de turno', 'module' => 'operations'],
            ['name' => 'shift_segments.create', 'label' => 'Crear segmentos de turno', 'module' => 'operations'],
            ['name' => 'shift_segments.update', 'label' => 'Editar segmentos de turno', 'module' => 'operations'],
            ['name' => 'shift_segments.delete', 'label' => 'Eliminar segmentos de turno', 'module' => 'operations'],
            ['name' => 'advance_measurements.view', 'label' => 'Ver mediciones de avance', 'module' => 'operations'],
            ['name' => 'advance_measurements.create', 'label' => 'Crear mediciones de avance', 'module' => 'operations'],
            ['name' => 'advance_measurements.update', 'label' => 'Editar mediciones de avance', 'module' => 'operations'],
            ['name' => 'advance_measurements.delete', 'label' => 'Eliminar mediciones de avance', 'module' => 'operations'],
            ['name' => 'blasting_reports.view', 'label' => 'Ver cierres de barrenacion', 'module' => 'operations'],
            ['name' => 'blasting_reports.create', 'label' => 'Crear cierres de barrenacion', 'module' => 'operations'],
            ['name' => 'blasting_reports.update', 'label' => 'Editar cierres de barrenacion', 'module' => 'operations'],
            ['name' => 'blasting_reports.delete', 'label' => 'Eliminar cierres de barrenacion', 'module' => 'operations'],
            ['name' => 'haulage_records.view', 'label' => 'Ver registros de acarreo', 'module' => 'operations'],
            ['name' => 'haulage_records.create', 'label' => 'Crear registros de acarreo', 'module' => 'operations'],
            ['name' => 'haulage_records.update', 'label' => 'Editar registros de acarreo', 'module' => 'operations'],
            ['name' => 'haulage_records.delete', 'label' => 'Eliminar registros de acarreo', 'module' => 'operations'],
            ['name' => 'catalogs.fronts.view', 'label' => 'Ver frentes', 'module' => 'catalogs'],
            ['name' => 'catalogs.fronts.create', 'label' => 'Crear frentes', 'module' => 'catalogs'],
            ['name' => 'catalogs.fronts.update', 'label' => 'Editar frentes', 'module' => 'catalogs'],
            ['name' => 'catalogs.fronts.delete', 'label' => 'Eliminar frentes', 'module' => 'catalogs'],
            ['name' => 'catalogs.crews.view', 'label' => 'Ver cuadrillas', 'module' => 'catalogs'],
            ['name' => 'catalogs.crews.create', 'label' => 'Crear cuadrillas', 'module' => 'catalogs'],
            ['name' => 'catalogs.crews.update', 'label' => 'Editar cuadrillas', 'module' => 'catalogs'],
            ['name' => 'catalogs.crews.delete', 'label' => 'Eliminar cuadrillas', 'module' => 'catalogs'],
            ['name' => 'catalogs.incident_categories.view', 'label' => 'Ver categorias de incidencia', 'module' => 'catalogs'],
            ['name' => 'catalogs.incident_categories.create', 'label' => 'Crear categorias de incidencia', 'module' => 'catalogs'],
            ['name' => 'catalogs.incident_categories.update', 'label' => 'Editar categorias de incidencia', 'module' => 'catalogs'],
            ['name' => 'catalogs.incident_categories.delete', 'label' => 'Eliminar categorias de incidencia', 'module' => 'catalogs'],
            ['name' => 'topography.conciliations.view', 'label' => 'Ver conciliaciones topograficas', 'module' => 'topography'],
            ['name' => 'topography.conciliations.create', 'label' => 'Crear conciliaciones topograficas', 'module' => 'topography'],
            ['name' => 'topography.conciliations.update', 'label' => 'Editar conciliaciones topograficas', 'module' => 'topography'],
            ['name' => 'topography.conciliations.delete', 'label' => 'Eliminar conciliaciones topograficas', 'module' => 'topography'],
            ['name' => 'payments.operational.view', 'label' => 'Ver pagos operativos', 'module' => 'finance'],
            ['name' => 'payments.operational.create', 'label' => 'Crear pagos operativos', 'module' => 'finance'],
            ['name' => 'payments.operational.update', 'label' => 'Editar pagos operativos', 'module' => 'finance'],
            ['name' => 'payments.operational.delete', 'label' => 'Eliminar pagos operativos', 'module' => 'finance'],
            ['name' => 'payments.rates.view', 'label' => 'Ver reglas de tarifa', 'module' => 'finance'],
            ['name' => 'payments.rates.create', 'label' => 'Crear reglas de tarifa', 'module' => 'finance'],
            ['name' => 'payments.rates.update', 'label' => 'Editar reglas de tarifa', 'module' => 'finance'],
            ['name' => 'payments.rates.delete', 'label' => 'Eliminar reglas de tarifa', 'module' => 'finance'],
            ['name' => 'payroll.periods.view', 'label' => 'Ver periodos de pre-nomina', 'module' => 'finance'],
            ['name' => 'payroll.periods.create', 'label' => 'Crear periodos de pre-nomina', 'module' => 'finance'],
            ['name' => 'payroll.periods.update', 'label' => 'Editar periodos de pre-nomina', 'module' => 'finance'],
            ['name' => 'payroll.periods.delete', 'label' => 'Eliminar periodos de pre-nomina', 'module' => 'finance'],
            ['name' => 'payroll.runs.view', 'label' => 'Ver corridas de pre-nomina', 'module' => 'finance'],
            ['name' => 'payroll.runs.create', 'label' => 'Crear corridas de pre-nomina', 'module' => 'finance'],
            ['name' => 'payroll.runs.update', 'label' => 'Editar corridas de pre-nomina', 'module' => 'finance'],
            ['name' => 'payroll.runs.delete', 'label' => 'Eliminar corridas de pre-nomina', 'module' => 'finance'],
            ['name' => 'payroll.acknowledgements.view', 'label' => 'Ver firmas de pre-nomina', 'module' => 'finance'],
            ['name' => 'payroll.acknowledgements.create', 'label' => 'Crear firmas de pre-nomina', 'module' => 'finance'],
            ['name' => 'payroll.acknowledgements.update', 'label' => 'Editar firmas de pre-nomina', 'module' => 'finance'],
            ['name' => 'payroll.acknowledgements.delete', 'label' => 'Eliminar firmas de pre-nomina', 'module' => 'finance'],
            ['name' => 'equipment.consumptions.view', 'label' => 'Ver equipo y consumos', 'module' => 'operations'],
            ['name' => 'equipment.consumptions.create', 'label' => 'Crear equipo y consumos', 'module' => 'operations'],
            ['name' => 'equipment.consumptions.update', 'label' => 'Editar equipo y consumos', 'module' => 'operations'],
            ['name' => 'equipment.consumptions.delete', 'label' => 'Eliminar equipo y consumos', 'module' => 'operations'],
            ['name' => 'warehouse.allocations.view', 'label' => 'Ver asignaciones de consumo', 'module' => 'supply_chain'],
            ['name' => 'warehouse.allocations.create', 'label' => 'Crear asignaciones de consumo', 'module' => 'supply_chain'],
            ['name' => 'warehouse.allocations.update', 'label' => 'Editar asignaciones de consumo', 'module' => 'supply_chain'],
            ['name' => 'warehouse.allocations.delete', 'label' => 'Eliminar asignaciones de consumo', 'module' => 'supply_chain'],
            ['name' => 'warehouse.requisitions.view', 'label' => 'Ver requisiciones de almacen', 'module' => 'supply_chain'],
            ['name' => 'warehouse.requisitions.create', 'label' => 'Crear requisiciones de almacen', 'module' => 'supply_chain'],
            ['name' => 'warehouse.requisitions.update', 'label' => 'Editar requisiciones de almacen', 'module' => 'supply_chain'],
            ['name' => 'warehouse.requisitions.delete', 'label' => 'Eliminar requisiciones de almacen', 'module' => 'supply_chain'],
            ['name' => 'purchases.requests.view', 'label' => 'Ver solicitudes de compra', 'module' => 'supply_chain'],
            ['name' => 'purchases.requests.create', 'label' => 'Crear solicitudes de compra', 'module' => 'supply_chain'],
            ['name' => 'purchases.requests.update', 'label' => 'Editar solicitudes de compra', 'module' => 'supply_chain'],
            ['name' => 'purchases.requests.delete', 'label' => 'Eliminar solicitudes de compra', 'module' => 'supply_chain'],
            ['name' => 'supply.items.view', 'label' => 'Ver catalogo de insumos', 'module' => 'supply_chain'],
            ['name' => 'supply.items.create', 'label' => 'Crear catalogo de insumos', 'module' => 'supply_chain'],
            ['name' => 'supply.items.update', 'label' => 'Editar catalogo de insumos', 'module' => 'supply_chain'],
            ['name' => 'supply.items.delete', 'label' => 'Eliminar catalogo de insumos', 'module' => 'supply_chain'],
            ['name' => 'environment.findings.view', 'label' => 'Ver hallazgos ambientales', 'module' => 'compliance'],
            ['name' => 'environment.findings.create', 'label' => 'Crear hallazgos ambientales', 'module' => 'compliance'],
            ['name' => 'environment.findings.update', 'label' => 'Editar hallazgos ambientales', 'module' => 'compliance'],
            ['name' => 'environment.findings.delete', 'label' => 'Eliminar hallazgos ambientales', 'module' => 'compliance'],
            ['name' => 'employees.view', 'label' => 'Ver empleados', 'module' => 'compliance'],
            ['name' => 'employees.create', 'label' => 'Crear empleados', 'module' => 'compliance'],
            ['name' => 'employees.update', 'label' => 'Editar empleados', 'module' => 'compliance'],
            ['name' => 'employees.delete', 'label' => 'Eliminar empleados', 'module' => 'compliance'],
            ['name' => 'employee.documents.view', 'label' => 'Ver documentos de empleados', 'module' => 'compliance'],
            ['name' => 'employee.documents.create', 'label' => 'Crear documentos de empleados', 'module' => 'compliance'],
            ['name' => 'employee.documents.update', 'label' => 'Editar documentos de empleados', 'module' => 'compliance'],
            ['name' => 'employee.documents.delete', 'label' => 'Eliminar documentos de empleados', 'module' => 'compliance'],
            ['name' => 'safety.talks.view', 'label' => 'Ver platicas de seguridad', 'module' => 'compliance'],
            ['name' => 'safety.talks.create', 'label' => 'Crear platicas de seguridad', 'module' => 'compliance'],
            ['name' => 'safety.talks.update', 'label' => 'Editar platicas de seguridad', 'module' => 'compliance'],
            ['name' => 'safety.talks.delete', 'label' => 'Eliminar platicas de seguridad', 'module' => 'compliance'],
            ['name' => 'training.sessions.view', 'label' => 'Ver capacitaciones', 'module' => 'compliance'],
            ['name' => 'training.sessions.create', 'label' => 'Crear capacitaciones', 'module' => 'compliance'],
            ['name' => 'training.sessions.update', 'label' => 'Editar capacitaciones', 'module' => 'compliance'],
            ['name' => 'training.sessions.delete', 'label' => 'Eliminar capacitaciones', 'module' => 'compliance'],
            ['name' => 'workflow.policies.view', 'label' => 'Ver politicas de deadline', 'module' => 'system'],
            ['name' => 'workflow.policies.create', 'label' => 'Crear politicas de deadline', 'module' => 'system'],
            ['name' => 'workflow.policies.update', 'label' => 'Editar politicas de deadline', 'module' => 'system'],
            ['name' => 'workflow.policies.delete', 'label' => 'Eliminar politicas de deadline', 'module' => 'system'],
            ['name' => 'operations.catalogs.manage', 'label' => 'Administrar catalogos operativos', 'module' => 'operations'],
            ['name' => 'shift.capture.create', 'label' => 'Crear turno', 'module' => 'operations'],
            ['name' => 'shift.capture.view', 'label' => 'Consultar turnos', 'module' => 'operations'],
            ['name' => 'shift.capture.incident', 'label' => 'Registrar incidencias de turno', 'module' => 'operations'],
            ['name' => 'shift.capture.evidence', 'label' => 'Registrar evidencias de turno', 'module' => 'operations'],
            ['name' => 'shift.capture.production', 'label' => 'Registrar produccion de turno', 'module' => 'operations'],
            ['name' => 'shift.capture.close', 'label' => 'Cerrar turnos', 'module' => 'operations'],
            ['name' => 'shift.validation.review', 'label' => 'Validar y conciliar turnos', 'module' => 'operations'],
        ])->map(fn (array $attributes) => Permission::query()->firstOrCreate(
            ['name' => $attributes['name']],
            $attributes,
        ));

        $adminRole = Role::query()->firstOrCreate(
            ['name' => 'admin'],
            ['label' => 'Administrador'],
        );
        $supervisorRole = Role::query()->firstOrCreate(
            ['name' => 'shift-supervisor'],
            ['label' => 'Supervisor de turno'],
        );

        $adminRole->permissions()->sync($permissions->pluck('id')->all());
        $supervisorRole->permissions()->sync(
            $permissions
                ->whereIn('name', [
                    'users.view',
                    'shift.capture.create',
                    'shift.capture.view',
                    'shift.capture.incident',
                    'shift.capture.evidence',
                    'shift.capture.production',
                    'shift.capture.close',
                    'shifts.view',
                    'productions.view',
                    'incidents.view',
                    'evidences.view',
                    'validations.view',
                    'shift_segments.view',
                    'advance_measurements.view',
                    'blasting_reports.view',
                    'haulage_records.view',
                    'shift.validation.review',
                    'operations.validation.view',
                    'operations.conflicts.view',
                    'operations.action_center.view',
                    'reporting.operations.view',
                    'reporting.payments.view',
                    'reporting.supply_chain.view',
                    'reporting.compliance.view',
                    'catalogs.fronts.view',
                    'catalogs.crews.view',
                    'catalogs.incident_categories.view',
                    'topography.conciliations.view',
                    'payments.operational.view',
                    'payments.rates.view',
                    'equipment.consumptions.view',
                    'warehouse.requisitions.view',
                    'purchases.requests.view',
                    'environment.findings.view',
                ])
                ->pluck('id')
                ->all(),
        );

        collect([
            ['code' => 'FR-01', 'label' => 'Frente Norte'],
            ['code' => 'FR-02', 'label' => 'Frente Sur'],
            ['code' => 'FR-03', 'label' => 'Frente Planta'],
        ])->each(fn (array $front) => ShiftFront::query()->firstOrCreate(
            ['code' => $front['code']],
            $front,
        ));

        collect([
            ['code' => 'CREW-NORTE', 'label' => 'Cuadrilla Norte'],
            ['code' => 'CREW-SUR', 'label' => 'Cuadrilla Sur'],
            ['code' => 'CREW-MANTTO', 'label' => 'Cuadrilla Mantenimiento'],
        ])->each(fn (array $crew) => ShiftCrew::query()->firstOrCreate(
            ['code' => $crew['code']],
            $crew,
        ));

        collect([
            ['front_id' => 'FR-01', 'crew_code' => 'CREW-NORTE', 'metric_type' => 'loads', 'unit' => 'viajes', 'rate' => 75, 'crew_bonus' => 50, 'is_active' => true],
            ['front_id' => 'FR-02', 'crew_code' => 'CREW-SUR', 'metric_type' => 'loads', 'unit' => 'viajes', 'rate' => 70, 'crew_bonus' => 45, 'is_active' => true],
            ['front_id' => null, 'crew_code' => 'CREW-MANTTO', 'metric_type' => 'hours', 'unit' => 'h', 'rate' => 20, 'crew_bonus' => 60, 'is_active' => true],
        ])->each(fn (array $rule) => PayrollRateRule::query()->firstOrCreate(
            [
                'front_id' => $rule['front_id'],
                'crew_code' => $rule['crew_code'],
                'metric_type' => $rule['metric_type'],
                'unit' => $rule['unit'],
            ],
            $rule,
        ));

        collect([
            ['code' => 'safety', 'label' => 'Seguridad', 'is_sensitive_default' => true],
            ['code' => 'operations', 'label' => 'Operacion', 'is_sensitive_default' => false],
            ['code' => 'maintenance', 'label' => 'Mantenimiento', 'is_sensitive_default' => false],
        ])->each(fn (array $category) => ShiftIncidentCategory::query()->firstOrCreate(
            ['code' => $category['code']],
            $category,
        ));

        $admin = User::query()->updateOrCreate([
            'email' => 'admin@mining-erp.test',
        ], [
            'name' => 'Mining ERP Admin',
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->roles()->sync([$adminRole->id]);

        $inactive = User::query()->updateOrCreate([
            'email' => 'inactive@mining-erp.test',
        ], [
            'name' => 'Inactive User',
            'password' => 'password',
            'is_active' => false,
        ]);
        $inactive->roles()->sync([$supervisorRole->id]);
    }
}
