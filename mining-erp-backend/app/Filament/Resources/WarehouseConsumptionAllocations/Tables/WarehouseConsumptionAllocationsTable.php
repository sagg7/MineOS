<?php

namespace App\Filament\Resources\WarehouseConsumptionAllocations\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WarehouseConsumptionAllocationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('equipmentConsumption.supply_name')
                    ->label(__('panel.resources.warehouse_allocations.fields.supply_name'))
                    ->searchable(),
                TextColumn::make('equipmentConsumption.front_id')
                    ->label(__('panel.resources.warehouse_allocations.fields.origin_front'))
                    ->placeholder(__('panel.common.na')),
                TextColumn::make('destination_type')
                    ->label(__('panel.resources.warehouse_allocations.fields.destination_type'))
                    ->badge(),
                TextColumn::make('destination_reference')
                    ->label(__('panel.resources.warehouse_allocations.fields.destination_reference'))
                    ->searchable(),
                TextColumn::make('quantity')
                    ->label(__('panel.resources.warehouse_allocations.fields.quantity'))
                    ->numeric(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
