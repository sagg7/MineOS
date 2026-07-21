<?php

namespace App\Filament\Resources\SafetyTalks;

use App\Filament\Resources\SafetyTalks\Pages\CreateSafetyTalk;
use App\Filament\Resources\SafetyTalks\Pages\EditSafetyTalk;
use App\Filament\Resources\SafetyTalks\Pages\ListSafetyTalks;
use App\Filament\Resources\SafetyTalks\Schemas\SafetyTalkForm;
use App\Filament\Resources\SafetyTalks\Tables\SafetyTalksTable;
use App\Models\SafetyTalk;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SafetyTalkResource extends Resource
{
    protected static ?string $model = SafetyTalk::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $recordTitleAttribute = 'topic';

    protected static ?string $slug = 'safety-talks';

    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return SafetyTalkForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SafetyTalksTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSafetyTalks::route('/'),
            'create' => CreateSafetyTalk::route('/create'),
            'edit' => EditSafetyTalk::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('safety.talks.view') || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('safety.talks.create') || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('safety.talks.update') || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('safety.talks.delete') || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.safety_talks.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.compliance');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.safety_talks.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.safety_talks.plural');
    }
}
