<?php

namespace App\Filament\Resources\SupplyItems\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SupplyItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label(__('panel.resources.supply_items.fields.code'))->searchable(),
                TextColumn::make('name')->label(__('panel.resources.supply_items.fields.name'))->searchable(),
                TextColumn::make('unit')->label(__('panel.resources.supply_items.fields.unit')),
                TextColumn::make('category')->label(__('panel.resources.supply_items.fields.category'))->placeholder(__('panel.common.na')),
                IconColumn::make('is_active')->label(__('panel.resources.supply_items.fields.is_active'))->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
