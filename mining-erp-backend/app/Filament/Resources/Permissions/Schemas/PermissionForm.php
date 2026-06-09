<?php

namespace App\Filament\Resources\Permissions\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PermissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('panel.resources.permissions.fields.name'))
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('label')
                    ->label(__('panel.resources.permissions.fields.label'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('module')
                    ->label(__('panel.resources.permissions.fields.module'))
                    ->required()
                    ->maxLength(255),
            ]);
    }
}
