<?php

namespace App\Filament\Resources\ShiftProductions\Schemas;

use App\Modules\Operations\Models\Shift;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ShiftProductionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('shift_id')
                    ->label(__('panel.resources.productions.fields.shift'))
                    ->options(Shift::query()->orderByDesc('id')->pluck('shift_code', 'id')->all())
                    ->searchable()
                    ->required(),
                TextInput::make('metric_type')
                    ->label(__('panel.resources.productions.fields.metric_type'))
                    ->required()
                    ->maxLength(40),
                TextInput::make('quantity')
                    ->label(__('panel.resources.productions.fields.quantity'))
                    ->numeric()
                    ->required(),
                TextInput::make('unit')
                    ->label(__('panel.resources.productions.fields.unit'))
                    ->required()
                    ->maxLength(20),
                Textarea::make('notes')
                    ->label(__('panel.resources.productions.fields.notes'))
                    ->columnSpanFull(),
            ]);
    }
}
