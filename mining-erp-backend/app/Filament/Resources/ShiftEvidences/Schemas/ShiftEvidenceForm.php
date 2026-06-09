<?php

namespace App\Filament\Resources\ShiftEvidences\Schemas;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftIncident;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ShiftEvidenceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('shift_id')
                    ->label(__('panel.resources.evidences.fields.shift'))
                    ->options(Shift::query()->orderByDesc('id')->pluck('shift_code', 'id')->all())
                    ->searchable()
                    ->required(),
                Select::make('shift_incident_id')
                    ->label(__('panel.resources.evidences.fields.incident'))
                    ->options(ShiftIncident::query()->orderByDesc('id')->pluck('category', 'id')->all())
                    ->searchable(),
                TextInput::make('file_name')
                    ->label(__('panel.resources.evidences.fields.file_name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('stored_path')
                    ->label(__('panel.resources.evidences.fields.stored_path'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('mime_type')
                    ->label(__('panel.resources.evidences.fields.mime_type'))
                    ->maxLength(150),
                TextInput::make('size_bytes')
                    ->label(__('panel.resources.evidences.fields.size_bytes'))
                    ->numeric()
                    ->default(0)
                    ->required(),
            ]);
    }
}
