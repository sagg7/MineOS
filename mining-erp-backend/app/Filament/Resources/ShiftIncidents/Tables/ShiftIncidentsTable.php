<?php

namespace App\Filament\Resources\ShiftIncidents\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShiftIncidentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['shift', 'creator'])->latest('id'))
            ->columns([
                TextColumn::make('shift.shift_code')
                    ->label(__('panel.resources.incidents.fields.shift'))
                    ->searchable(),
                TextColumn::make('category')
                    ->label(__('panel.resources.incidents.fields.category'))
                    ->searchable(),
                TextColumn::make('description')
                    ->label(__('panel.resources.incidents.fields.description'))
                    ->limit(60)
                    ->wrap(),
                IconColumn::make('is_sensitive')
                    ->label(__('panel.resources.incidents.fields.is_sensitive'))
                    ->boolean(),
                TextColumn::make('creator.name')
                    ->label(__('panel.resources.incidents.fields.created_by'))
                    ->placeholder(__('panel.common.na')),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
