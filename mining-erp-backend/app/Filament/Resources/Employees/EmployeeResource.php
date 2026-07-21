<?php

namespace App\Filament\Resources\Employees;

use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\Employees\Pages\EditEmployee;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Employees\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\Employees\RelationManagers\TrainingSessionsRelationManager;
use App\Filament\Resources\Employees\Schemas\EmployeeForm;
use App\Filament\Resources\Employees\Tables\EmployeesTable;
use App\Models\Employee;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'full_name';

    protected static ?string $slug = 'employees';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return EmployeeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            DocumentsRelationManager::class,
            TrainingSessionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployees::route('/'),
            'create' => CreateEmployee::route('/create'),
            'edit' => EditEmployee::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('employees.view') || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('employees.create') || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('employees.update') || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('employees.delete') || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.employees.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.compliance');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.employees.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.employees.plural');
    }
}
