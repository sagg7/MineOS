<?php

namespace App\Filament\Resources\ShiftIncidents\Schemas;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftIncidentCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ShiftIncidentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('shift_id')
                    ->label(__('panel.resources.incidents.fields.shift'))
                    ->options(Shift::query()->orderByDesc('id')->pluck('shift_code', 'id')->all())
                    ->searchable()
                    ->required(),
                Select::make('category')
                    ->label(__('panel.resources.incidents.fields.category'))
                    ->options(ShiftIncidentCategory::query()->orderBy('label')->pluck('label', 'code')->all())
                    ->searchable()
                    ->required(),
                Textarea::make('description')
                    ->label(__('panel.resources.incidents.fields.description'))
                    ->required()
                    ->columnSpanFull(),
                Toggle::make('is_sensitive')
                    ->label(__('panel.resources.incidents.fields.is_sensitive'))
                    ->default(false)
                    ->required(),
            ]);
    }
}
