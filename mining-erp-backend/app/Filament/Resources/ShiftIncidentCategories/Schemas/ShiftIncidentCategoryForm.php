<?php

namespace App\Filament\Resources\ShiftIncidentCategories\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ShiftIncidentCategoryForm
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
                Toggle::make('is_sensitive_default')
                    ->label(__('panel.resources.catalogs.incident_categories.sensitive'))
                    ->required(),
            ]);
    }
}
