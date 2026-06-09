<?php

namespace App\Filament\Resources\ShiftCrews\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ShiftCrewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label(__('panel.common.code'))
                    ->required()
                    ->maxLength(60),
                TextInput::make('label')
                    ->label(__('panel.common.label'))
                    ->required()
                    ->maxLength(255),
            ]);
    }
}
