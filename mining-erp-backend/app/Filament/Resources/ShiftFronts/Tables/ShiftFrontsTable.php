<?php

namespace App\Filament\Resources\ShiftFronts\Tables;

use App\Modules\Operations\Models\Shift;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ShiftFrontsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('panel.common.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('label')
                    ->label(__('panel.common.label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('usage')
                    ->label(__('panel.common.usage'))
                    ->state(fn ($record): int => Shift::query()->where('front_id', $record->code)->count()),
            ])
            ->filters([
                //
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
