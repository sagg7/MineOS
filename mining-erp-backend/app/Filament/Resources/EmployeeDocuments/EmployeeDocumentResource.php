<?php

namespace App\Filament\Resources\EmployeeDocuments;

use App\Filament\Resources\EmployeeDocuments\Pages\CreateEmployeeDocument;
use App\Filament\Resources\EmployeeDocuments\Pages\EditEmployeeDocument;
use App\Filament\Resources\EmployeeDocuments\Pages\ListEmployeeDocuments;
use App\Filament\Resources\EmployeeDocuments\Schemas\EmployeeDocumentForm;
use App\Filament\Resources\EmployeeDocuments\Tables\EmployeeDocumentsTable;
use App\Models\EmployeeDocument;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeDocumentResource extends Resource
{
    protected static ?string $model = EmployeeDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $slug = 'employee-documents';

    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return EmployeeDocumentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeeDocumentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployeeDocuments::route('/'),
            'create' => CreateEmployeeDocument::route('/create'),
            'edit' => EditEmployeeDocument::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('employee.documents.view') || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('employee.documents.create') || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('employee.documents.update') || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('employee.documents.delete') || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.employee_documents.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.compliance');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.employee_documents.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.employee_documents.plural');
    }
}
