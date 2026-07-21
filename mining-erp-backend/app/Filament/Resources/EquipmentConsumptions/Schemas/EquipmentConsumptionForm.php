<?php

namespace App\Filament\Resources\EquipmentConsumptions\Schemas;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftFront;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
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
            Placeholder::make('allocation_hint')
                ->label(__('panel.resources.equipment.fields.allocations'))
                ->content(__('panel.resources.equipment.hints.allocations')),
            Repeater::make('allocations')
                ->label(__('panel.resources.equipment.fields.allocations'))
                ->relationship()
                ->minItems(1)
                ->schema([
                    Select::make('destination_type')
                        ->label(__('panel.resources.equipment.fields.destination_type'))
                        ->options([
                            'front' => __('panel.resources.warehouse_allocations.destination_types.front'),
                            'equipment' => __('panel.resources.warehouse_allocations.destination_types.equipment'),
                            'machinery' => __('panel.resources.warehouse_allocations.destination_types.machinery'),
                            'yard' => __('panel.resources.warehouse_allocations.destination_types.yard'),
                            'truck' => __('panel.resources.warehouse_allocations.destination_types.truck'),
                            'warehouse' => __('panel.resources.warehouse_allocations.destination_types.warehouse'),
                            'other' => __('panel.resources.warehouse_allocations.destination_types.other'),
                        ])
                        ->required()
                        ->native(false),
                    TextInput::make('destination_reference')
                        ->label(__('panel.resources.equipment.fields.destination_reference'))
                        ->helperText(__('panel.resources.equipment.hints.destination_reference'))
                        ->required()
                        ->maxLength(120),
                    TextInput::make('quantity')
                        ->label(__('panel.resources.equipment.fields.quantity'))
                        ->numeric()
                        ->required(),
                    Textarea::make('notes')
                        ->label(__('panel.resources.equipment.fields.notes')),
                ])
                ->columnSpanFull(),
        ]);
    }
}
