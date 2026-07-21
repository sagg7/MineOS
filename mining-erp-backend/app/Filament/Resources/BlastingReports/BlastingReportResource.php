<?php

namespace App\Filament\Resources\BlastingReports;

use App\Filament\Resources\BlastingReports\Pages\CreateBlastingReport;
use App\Filament\Resources\BlastingReports\Pages\EditBlastingReport;
use App\Filament\Resources\BlastingReports\Pages\ListBlastingReports;
use App\Filament\Resources\BlastingReports\Schemas\BlastingReportForm;
use App\Filament\Resources\BlastingReports\Tables\BlastingReportsTable;
use App\Modules\Operations\Models\ShiftBlastingReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BlastingReportResource extends Resource
{
    protected static ?string $model = ShiftBlastingReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?string $recordTitleAttribute = 'blast_hole_type';

    protected static ?string $slug = 'blasting-reports';

    protected static ?int $navigationSort = 14;

    public static function form(Schema $schema): Schema
    {
        return BlastingReportForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BlastingReportsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBlastingReports::route('/'),
            'create' => CreateBlastingReport::route('/create'),
            'edit' => EditBlastingReport::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('blasting_reports.view')
            || auth()->user()?->hasPermission('shift.capture.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('blasting_reports.create')
            || auth()->user()?->hasPermission('shift.capture.close')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('blasting_reports.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('blasting_reports.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.blasting_reports.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.blasting_reports.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.blasting_reports.plural');
    }
}
