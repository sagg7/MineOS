<?php

namespace App\Filament\Resources\EnvironmentalFindings;

use App\Filament\Resources\EnvironmentalFindings\Pages\CreateEnvironmentalFinding;
use App\Filament\Resources\EnvironmentalFindings\Pages\EditEnvironmentalFinding;
use App\Filament\Resources\EnvironmentalFindings\Pages\ListEnvironmentalFindings;
use App\Filament\Resources\EnvironmentalFindings\Schemas\EnvironmentalFindingForm;
use App\Filament\Resources\EnvironmentalFindings\Tables\EnvironmentalFindingsTable;
use App\Modules\Environment\Models\EnvironmentalFinding;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EnvironmentalFindingResource extends Resource
{
    protected static ?string $model = EnvironmentalFinding::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?string $recordTitleAttribute = 'finding_type';

    protected static ?string $slug = 'environmental-findings';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return EnvironmentalFindingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EnvironmentalFindingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnvironmentalFindings::route('/'),
            'create' => CreateEnvironmentalFinding::route('/create'),
            'edit' => EditEnvironmentalFinding::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('environment.findings.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('environment.findings.create')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('environment.findings.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('environment.findings.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.environment.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.compliance');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.environment.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.environment.plural');
    }
}
