<?php

namespace App\Filament\Resources\EquipmentConsumptions\Schemas;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftFront;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EquipmentConsumptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('shift_id')
                ->label(__('panel.resources.equipment.fields.shift'))
                ->options(Shift::query()->orderByDesc('id')->pluck('shift_code', 'id')->all())
                ->searchable(),
            Select::make('front_id')
                ->label(__('panel.resources.equipment.fields.front_id'))
                ->options(ShiftFront::query()->orderBy('label')->pluck('label', 'code')->all())
                ->searchable()
                ->native(false),
            TextInput::make('equipment_name')->label(__('panel.resources.equipment.fields.equipment_name'))->required(),
            TextInput::make('supply_name')->label(__('panel.resources.equipment.fields.supply_name'))->required(),
            TextInput::make('quantity')->label(__('panel.resources.equipment.fields.quantity'))->numeric()->required(),
            TextInput::make('unit')->label(__('panel.resources.equipment.fields.unit'))->required(),
            TextInput::make('activity')->label(__('panel.resources.equipment.fields.activity'))->maxLength(120),
            Textarea::make('notes')->label(__('panel.resources.equipment.fields.notes'))->columnSpanFull(),
            Textarea::make('evidence_notes')->label(__('panel.resources.equipment.fields.evidence_notes'))->columnSpanFull(),
        ]);
    }
}
