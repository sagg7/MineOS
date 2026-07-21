<?php

namespace App\Filament\Resources\TrainingSessions;

use App\Filament\Resources\TrainingSessions\Pages\CreateTrainingSession;
use App\Filament\Resources\TrainingSessions\Pages\EditTrainingSession;
use App\Filament\Resources\TrainingSessions\Pages\ListTrainingSessions;
use App\Filament\Resources\TrainingSessions\Schemas\TrainingSessionForm;
use App\Filament\Resources\TrainingSessions\Tables\TrainingSessionsTable;
use App\Models\TrainingSession;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TrainingSessionResource extends Resource
{
    protected static ?string $model = TrainingSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $slug = 'training-sessions';

    protected static ?int $navigationSort = 12;

    public static function form(Schema $schema): Schema
    {
        return TrainingSessionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TrainingSessionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTrainingSessions::route('/'),
            'create' => CreateTrainingSession::route('/create'),
            'edit' => EditTrainingSession::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('training.sessions.view') || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('training.sessions.create') || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('training.sessions.update') || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('training.sessions.delete') || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.training_sessions.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.compliance');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.training_sessions.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.training_sessions.plural');
    }
}
