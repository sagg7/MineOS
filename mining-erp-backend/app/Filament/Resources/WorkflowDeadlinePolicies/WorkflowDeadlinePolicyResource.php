<?php

namespace App\Filament\Resources\WorkflowDeadlinePolicies;

use App\Filament\Resources\WorkflowDeadlinePolicies\Pages\CreateWorkflowDeadlinePolicy;
use App\Filament\Resources\WorkflowDeadlinePolicies\Pages\EditWorkflowDeadlinePolicy;
use App\Filament\Resources\WorkflowDeadlinePolicies\Pages\ListWorkflowDeadlinePolicies;
use App\Filament\Resources\WorkflowDeadlinePolicies\Schemas\WorkflowDeadlinePolicyForm;
use App\Filament\Resources\WorkflowDeadlinePolicies\Tables\WorkflowDeadlinePoliciesTable;
use App\Models\WorkflowDeadlinePolicy;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class WorkflowDeadlinePolicyResource extends Resource
{
    protected static ?string $model = WorkflowDeadlinePolicy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $recordTitleAttribute = 'label';

    protected static ?string $slug = 'workflow-deadline-policies';

    protected static ?int $navigationSort = 50;

    public static function form(Schema $schema): Schema
    {
        return WorkflowDeadlinePolicyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WorkflowDeadlinePoliciesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkflowDeadlinePolicies::route('/'),
            'create' => CreateWorkflowDeadlinePolicy::route('/create'),
            'edit' => EditWorkflowDeadlinePolicy::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('workflow.policies.view') || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('workflow.policies.create') || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('workflow.policies.update') || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('workflow.policies.delete') || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.workflow_deadline_policies.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.system');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.workflow_deadline_policies.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.workflow_deadline_policies.plural');
    }
}
