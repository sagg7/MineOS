<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Models\Permission;
use App\Models\Role;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('panel.resources.roles.fields.name'))
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('label')
                    ->label(__('panel.resources.roles.fields.label'))
                    ->required()
                    ->maxLength(255),
                Section::make(__('panel.resources.roles.matrix.title'))
                    ->description(__('panel.resources.roles.matrix.description'))
                    ->extraAttributes(['class' => 'mineos-permission-matrix-section'])
                    ->schema([
                        Grid::make(['default' => 5])
                            ->extraAttributes(['class' => 'mineos-permission-matrix-grid'])
                            ->schema(static::crudMatrixSchema()),
                    ]),
                CheckboxList::make('additional_permissions')
                    ->label(__('panel.resources.roles.fields.additional_permissions'))
                    ->options(static::additionalPermissionOptions())
                    ->columns(2)
                    ->bulkToggleable(),
            ]);
    }

    /**
     * @return array<string, array{label: string, permissions: array{create: ?string, view: ?string, update: ?string, delete: ?string}}>
     */
    public static function crudMatrixDefinitions(): array
    {
        return [
            'users' => [
                'label' => __('panel.resources.users.plural'),
                'permissions' => [
                    'create' => 'users.create',
                    'view' => 'users.view',
                    'update' => 'users.update',
                    'delete' => 'users.delete',
                ],
            ],
            'roles' => [
                'label' => __('panel.resources.roles.plural'),
                'permissions' => [
                    'create' => 'roles.create',
                    'view' => 'roles.view',
                    'update' => 'roles.update',
                    'delete' => 'roles.delete',
                ],
            ],
            'permissions' => [
                'label' => __('panel.resources.permissions.plural'),
                'permissions' => [
                    'create' => 'permissions.create',
                    'view' => 'permissions.view',
                    'update' => 'permissions.update',
                    'delete' => 'permissions.delete',
                ],
            ],
            'shifts' => [
                'label' => __('panel.resources.shifts.plural'),
                'permissions' => [
                    'create' => 'shifts.create',
                    'view' => 'shifts.view',
                    'update' => 'shifts.update',
                    'delete' => 'shifts.delete',
                ],
            ],
            'productions' => [
                'label' => __('panel.resources.productions.plural'),
                'permissions' => [
                    'create' => 'productions.create',
                    'view' => 'productions.view',
                    'update' => 'productions.update',
                    'delete' => 'productions.delete',
                ],
            ],
            'incidents' => [
                'label' => __('panel.resources.incidents.plural'),
                'permissions' => [
                    'create' => 'incidents.create',
                    'view' => 'incidents.view',
                    'update' => 'incidents.update',
                    'delete' => 'incidents.delete',
                ],
            ],
            'evidences' => [
                'label' => __('panel.resources.evidences.plural'),
                'permissions' => [
                    'create' => 'evidences.create',
                    'view' => 'evidences.view',
                    'update' => 'evidences.update',
                    'delete' => 'evidences.delete',
                ],
            ],
            'validations_resource' => [
                'label' => __('panel.resources.validations.plural'),
                'permissions' => [
                    'create' => 'validations.create',
                    'view' => 'validations.view',
                    'update' => 'validations.update',
                    'delete' => 'validations.delete',
                ],
            ],
            'shift_segments' => [
                'label' => __('panel.resources.shift_segments.plural'),
                'permissions' => [
                    'create' => 'shift_segments.create',
                    'view' => 'shift_segments.view',
                    'update' => 'shift_segments.update',
                    'delete' => 'shift_segments.delete',
                ],
            ],
            'advance_measurements' => [
                'label' => __('panel.resources.advance_measurements.plural'),
                'permissions' => [
                    'create' => 'advance_measurements.create',
                    'view' => 'advance_measurements.view',
                    'update' => 'advance_measurements.update',
                    'delete' => 'advance_measurements.delete',
                ],
            ],
            'blasting_reports' => [
                'label' => __('panel.resources.blasting_reports.plural'),
                'permissions' => [
                    'create' => 'blasting_reports.create',
                    'view' => 'blasting_reports.view',
                    'update' => 'blasting_reports.update',
                    'delete' => 'blasting_reports.delete',
                ],
            ],
            'haulage_records' => [
                'label' => __('panel.resources.haulage_records.plural'),
                'permissions' => [
                    'create' => 'haulage_records.create',
                    'view' => 'haulage_records.view',
                    'update' => 'haulage_records.update',
                    'delete' => 'haulage_records.delete',
                ],
            ],
            'fronts' => [
                'label' => __('panel.resources.catalogs.fronts.plural'),
                'permissions' => [
                    'create' => 'catalogs.fronts.create',
                    'view' => 'catalogs.fronts.view',
                    'update' => 'catalogs.fronts.update',
                    'delete' => 'catalogs.fronts.delete',
                ],
            ],
            'crews' => [
                'label' => __('panel.resources.catalogs.crews.plural'),
                'permissions' => [
                    'create' => 'catalogs.crews.create',
                    'view' => 'catalogs.crews.view',
                    'update' => 'catalogs.crews.update',
                    'delete' => 'catalogs.crews.delete',
                ],
            ],
            'incident_categories' => [
                'label' => __('panel.resources.catalogs.incident_categories.plural'),
                'permissions' => [
                    'create' => 'catalogs.incident_categories.create',
                    'view' => 'catalogs.incident_categories.view',
                    'update' => 'catalogs.incident_categories.update',
                    'delete' => 'catalogs.incident_categories.delete',
                ],
            ],
            'topography' => [
                'label' => __('panel.resources.topography.plural'),
                'permissions' => [
                    'create' => 'topography.conciliations.create',
                    'view' => 'topography.conciliations.view',
                    'update' => 'topography.conciliations.update',
                    'delete' => 'topography.conciliations.delete',
                ],
            ],
            'payments' => [
                'label' => __('panel.resources.payments.plural'),
                'permissions' => [
                    'create' => 'payments.operational.create',
                    'view' => 'payments.operational.view',
                    'update' => 'payments.operational.update',
                    'delete' => 'payments.operational.delete',
                ],
            ],
            'payroll_rates' => [
                'label' => __('panel.resources.payroll_rates.plural'),
                'permissions' => [
                    'create' => 'payments.rates.create',
                    'view' => 'payments.rates.view',
                    'update' => 'payments.rates.update',
                    'delete' => 'payments.rates.delete',
                ],
            ],
            'payroll_periods' => [
                'label' => __('panel.resources.payroll_periods.plural'),
                'permissions' => [
                    'create' => 'payroll.periods.create',
                    'view' => 'payroll.periods.view',
                    'update' => 'payroll.periods.update',
                    'delete' => 'payroll.periods.delete',
                ],
            ],
            'payroll_runs' => [
                'label' => __('panel.resources.payroll_runs.plural'),
                'permissions' => [
                    'create' => 'payroll.runs.create',
                    'view' => 'payroll.runs.view',
                    'update' => 'payroll.runs.update',
                    'delete' => 'payroll.runs.delete',
                ],
            ],
            'payroll_acknowledgements' => [
                'label' => __('panel.resources.payroll_acknowledgements.plural'),
                'permissions' => [
                    'create' => 'payroll.acknowledgements.create',
                    'view' => 'payroll.acknowledgements.view',
                    'update' => 'payroll.acknowledgements.update',
                    'delete' => 'payroll.acknowledgements.delete',
                ],
            ],
            'equipment' => [
                'label' => __('panel.resources.equipment.plural'),
                'permissions' => [
                    'create' => 'equipment.consumptions.create',
                    'view' => 'equipment.consumptions.view',
                    'update' => 'equipment.consumptions.update',
                    'delete' => 'equipment.consumptions.delete',
                ],
            ],
            'warehouse_allocations' => [
                'label' => __('panel.resources.warehouse_allocations.plural'),
                'permissions' => [
                    'create' => 'warehouse.allocations.create',
                    'view' => 'warehouse.allocations.view',
                    'update' => 'warehouse.allocations.update',
                    'delete' => 'warehouse.allocations.delete',
                ],
            ],
            'warehouse' => [
                'label' => __('panel.resources.warehouse.plural'),
                'permissions' => [
                    'create' => 'warehouse.requisitions.create',
                    'view' => 'warehouse.requisitions.view',
                    'update' => 'warehouse.requisitions.update',
                    'delete' => 'warehouse.requisitions.delete',
                ],
            ],
            'purchases' => [
                'label' => __('panel.resources.purchases.plural'),
                'permissions' => [
                    'create' => 'purchases.requests.create',
                    'view' => 'purchases.requests.view',
                    'update' => 'purchases.requests.update',
                    'delete' => 'purchases.requests.delete',
                ],
            ],
            'supply_items' => [
                'label' => __('panel.resources.supply_items.plural'),
                'permissions' => [
                    'create' => 'supply.items.create',
                    'view' => 'supply.items.view',
                    'update' => 'supply.items.update',
                    'delete' => 'supply.items.delete',
                ],
            ],
            'environment' => [
                'label' => __('panel.resources.environment.plural'),
                'permissions' => [
                    'create' => 'environment.findings.create',
                    'view' => 'environment.findings.view',
                    'update' => 'environment.findings.update',
                    'delete' => 'environment.findings.delete',
                ],
            ],
            'employees' => [
                'label' => __('panel.resources.employees.plural'),
                'permissions' => [
                    'create' => 'employees.create',
                    'view' => 'employees.view',
                    'update' => 'employees.update',
                    'delete' => 'employees.delete',
                ],
            ],
            'employee_documents' => [
                'label' => __('panel.resources.employee_documents.plural'),
                'permissions' => [
                    'create' => 'employee.documents.create',
                    'view' => 'employee.documents.view',
                    'update' => 'employee.documents.update',
                    'delete' => 'employee.documents.delete',
                ],
            ],
            'safety_talks' => [
                'label' => __('panel.resources.safety_talks.plural'),
                'permissions' => [
                    'create' => 'safety.talks.create',
                    'view' => 'safety.talks.view',
                    'update' => 'safety.talks.update',
                    'delete' => 'safety.talks.delete',
                ],
            ],
            'training_sessions' => [
                'label' => __('panel.resources.training_sessions.plural'),
                'permissions' => [
                    'create' => 'training.sessions.create',
                    'view' => 'training.sessions.view',
                    'update' => 'training.sessions.update',
                    'delete' => 'training.sessions.delete',
                ],
            ],
            'workflow_policies' => [
                'label' => __('panel.resources.workflow_deadline_policies.plural'),
                'permissions' => [
                    'create' => 'workflow.policies.create',
                    'view' => 'workflow.policies.view',
                    'update' => 'workflow.policies.update',
                    'delete' => 'workflow.policies.delete',
                ],
            ],
            'reporting' => [
                'label' => __('panel.reporting.title'),
                'permissions' => [
                    'create' => null,
                    'view' => 'reporting.operations.view',
                    'update' => null,
                    'delete' => null,
                ],
            ],
            'validation' => [
                'label' => __('panel.validation.title'),
                'permissions' => [
                    'create' => null,
                    'view' => 'operations.validation.view',
                    'update' => null,
                    'delete' => null,
                ],
            ],
            'conflicts' => [
                'label' => __('panel.conflicts.title'),
                'permissions' => [
                    'create' => null,
                    'view' => 'operations.conflicts.view',
                    'update' => null,
                    'delete' => null,
                ],
            ],
            'audit' => [
                'label' => __('panel.audit.title'),
                'permissions' => [
                    'create' => null,
                    'view' => 'system.audit.view',
                    'update' => null,
                    'delete' => null,
                ],
            ],
            'security' => [
                'label' => __('panel.security.title'),
                'permissions' => [
                    'create' => null,
                    'view' => 'system.security.view',
                    'update' => null,
                    'delete' => null,
                ],
            ],
            'logs' => [
                'label' => __('panel.logs.title'),
                'permissions' => [
                    'create' => null,
                    'view' => 'system.logs.view',
                    'update' => null,
                    'delete' => null,
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function crudPermissionNames(): array
    {
        $names = [];

        foreach (static::crudMatrixDefinitions() as $definition) {
            foreach ($definition['permissions'] as $permissionName) {
                if ($permissionName !== null) {
                    $names[] = $permissionName;
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @return array<int, string>
     */
    public static function additionalPermissionOptions(): array
    {
        return Permission::query()
            ->whereNotIn('name', static::crudPermissionNames())
            ->orderBy('module')
            ->orderBy('label')
            ->get()
            ->mapWithKeys(fn (Permission $permission): array => [
                $permission->id => "{$permission->label} ({$permission->module})",
            ])
            ->all();
    }

    public static function fillPermissionData(?Role $role): array
    {
        $grantedNames = $role?->permissions()->pluck('name')->all() ?? [];
        $additionalPermissionIds = $role?->permissions()
            ->whereNotIn('name', static::crudPermissionNames())
            ->pluck('permissions.id')
            ->map(fn ($id): string => (string) $id)
            ->all() ?? [];

        $permissionMatrix = [];

        foreach (static::crudMatrixDefinitions() as $sectionKey => $definition) {
            foreach ($definition['permissions'] as $action => $permissionName) {
                $permissionMatrix[$sectionKey][$action] = $permissionName !== null
                    && in_array($permissionName, $grantedNames, true);
            }
        }

        return [
            'permission_matrix' => $permissionMatrix,
            'additional_permissions' => $additionalPermissionIds,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<int>
     */
    public static function resolvePermissionIds(array $data): array
    {
        $selectedPermissionNames = [];
        $permissionMatrix = $data['permission_matrix'] ?? [];

        foreach (static::crudMatrixDefinitions() as $sectionKey => $definition) {
            foreach ($definition['permissions'] as $action => $permissionName) {
                if (
                    $permissionName !== null
                    && (($permissionMatrix[$sectionKey][$action] ?? false) === true)
                ) {
                    $selectedPermissionNames[] = $permissionName;
                }
            }
        }

        $crudPermissionIds = Permission::query()
            ->whereIn('name', $selectedPermissionNames)
            ->pluck('id')
            ->all();

        $additionalPermissionIds = collect($data['additional_permissions'] ?? [])
            ->map(fn ($id): int => (int) $id)
            ->all();

        return array_values(array_unique([...$crudPermissionIds, ...$additionalPermissionIds]));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function stripPermissionFields(array $data): array
    {
        unset($data['permission_matrix'], $data['additional_permissions']);

        return $data;
    }

    /**
     * @return array<int, Component>
     */
    protected static function crudMatrixSchema(): array
    {
        $schema = [
            Placeholder::make('matrix_header_section')
                ->hiddenLabel()
                ->content(__('panel.resources.roles.matrix.headers.section')),
            Placeholder::make('matrix_header_create')
                ->hiddenLabel()
                ->content(__('panel.resources.roles.matrix.headers.create')),
            Placeholder::make('matrix_header_view')
                ->hiddenLabel()
                ->content(__('panel.resources.roles.matrix.headers.view')),
            Placeholder::make('matrix_header_update')
                ->hiddenLabel()
                ->content(__('panel.resources.roles.matrix.headers.update')),
            Placeholder::make('matrix_header_delete')
                ->hiddenLabel()
                ->content(__('panel.resources.roles.matrix.headers.delete')),
        ];

        foreach (static::crudMatrixDefinitions() as $sectionKey => $definition) {
            $schema[] = Placeholder::make("matrix_label_{$sectionKey}")
                ->hiddenLabel()
                ->content($definition['label']);

            foreach (['create', 'view', 'update', 'delete'] as $action) {
                $permissionName = $definition['permissions'][$action];

                $schema[] = Checkbox::make("permission_matrix.{$sectionKey}.{$action}")
                    ->hiddenLabel()
                    ->disabled($permissionName === null)
                    ->dehydrated($permissionName !== null);
            }
        }

        return $schema;
    }
}
