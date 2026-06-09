<?php

namespace App\Filament\Resources\ShiftProductions\Tables;

use App\Modules\Operations\Models\ShiftProduction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShiftProductionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['shift', 'creator'])->latest('id'))
            ->columns([
                TextColumn::make('shift.shift_code')
                    ->label(__('panel.resources.productions.fields.shift'))
                    ->searchable(),
                TextColumn::make('metric_type')
                    ->label(__('panel.resources.productions.fields.metric_type'))
                    ->searchable(),
                TextColumn::make('quantity')
                    ->label(__('panel.resources.productions.fields.quantity'))
                    ->numeric(),
                TextColumn::make('unit')
                    ->label(__('panel.resources.productions.fields.unit')),
                TextColumn::make('creator.name')
                    ->label(__('panel.resources.productions.fields.created_by'))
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
