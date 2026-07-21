<?php

namespace App\Filament\Resources\SupplyItems\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SupplyItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(__('panel.resources.supply_items.fields.code'))->required()->maxLength(60),
            TextInput::make('name')->label(__('panel.resources.supply_items.fields.name'))->required(),
            TextInput::make('unit')->label(__('panel.resources.supply_items.fields.unit'))->required()->maxLength(20),
            TextInput::make('category')->label(__('panel.resources.supply_items.fields.category'))->maxLength(80),
            Toggle::make('is_active')->label(__('panel.resources.supply_items.fields.is_active'))->default(true),
        ]);
    }
}
