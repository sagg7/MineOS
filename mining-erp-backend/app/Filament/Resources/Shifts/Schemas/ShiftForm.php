<?php

namespace App\Filament\Resources\Shifts\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Schema;

class ShiftForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('shift_code')
                    ->label(__('panel.resources.shifts.fields.shift_code'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('front_id')
                    ->label(__('panel.resources.shifts.fields.front_id'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('crew_name')
                    ->label(__('panel.resources.shifts.fields.crew_name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('supervisor_name')
                    ->label(__('panel.resources.shifts.fields.supervisor_name'))
                    ->required()
                    ->maxLength(255),
                ToggleButtons::make('status')
                    ->label(__('panel.resources.shifts.fields.status'))
                    ->inline()
                    ->options([
                        'open' => __('panel.common.open'),
                        'closed' => __('panel.common.closed'),
                    ])
                    ->required(),
                Textarea::make('notes')
                    ->label(__('panel.resources.shifts.fields.notes'))
                    ->columnSpanFull(),
            ]);
    }
}
