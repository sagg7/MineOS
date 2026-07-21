<?php

namespace App\Filament\Resources\WarehouseConsumptionAllocations\Schemas;

use App\Modules\Assets\Models\EquipmentConsumption;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class WarehouseConsumptionAllocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('equipment_consumption_id')
                ->label(__('panel.resources.warehouse_allocations.fields.equipment_consumption'))
                ->options(
                    EquipmentConsumption::query()
                        ->orderByDesc('id')
                        ->get()
                        ->mapWithKeys(fn (EquipmentConsumption $consumption): array => [
                            $consumption->id => "{$consumption->supply_name} | {$consumption->front_id} | {$consumption->quantity} {$consumption->unit}",
                        ])
                        ->all(),
                )
                ->searchable()
                ->required(),
            Select::make('destination_type')
                ->label(__('panel.resources.warehouse_allocations.fields.destination_type'))
                ->options([
                    'front' => __('panel.resources.haulage_records.location_types.front'),
                    'yard' => __('panel.resources.haulage_records.location_types.yard'),
                    'truck' => __('panel.resources.haulage_records.location_types.truck'),
                    'equipment' => __('panel.resources.warehouse_allocations.destination_types.equipment'),
                    'machinery' => __('panel.resources.warehouse_allocations.destination_types.machinery'),
                ])
                ->required(),
            TextInput::make('destination_reference')
                ->label(__('panel.resources.warehouse_allocations.fields.destination_reference'))
                ->required()
                ->maxLength(255),
            TextInput::make('quantity')
                ->label(__('panel.resources.warehouse_allocations.fields.quantity'))
                ->numeric()
                ->required(),
            Textarea::make('notes')
                ->label(__('panel.resources.warehouse_allocations.fields.notes'))
                ->columnSpanFull(),
        ]);
    }
}
