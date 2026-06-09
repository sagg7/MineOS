<?php

namespace App\Filament\Resources\EquipmentConsumptions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EquipmentConsumptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('shift')->latest('id'))
            ->columns([
                TextColumn::make('equipment_name')->label(__('panel.resources.equipment.fields.equipment_name'))->searchable(),
                TextColumn::make('supply_name')->label(__('panel.resources.equipment.fields.supply_name'))->searchable(),
                TextColumn::make('shift.shift_code')->label(__('panel.resources.equipment.fields.shift'))->placeholder(__('panel.common.na')),
                TextColumn::make('front_id')->label(__('panel.resources.equipment.fields.front_id'))->placeholder(__('panel.common.na')),
                TextColumn::make('quantity')->label(__('panel.resources.equipment.fields.quantity'))->numeric(),
                TextColumn::make('unit')->label(__('panel.resources.equipment.fields.unit')),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
