<?php

namespace App\Filament\Resources\ShiftValidations\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShiftValidationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['shift', 'reviewer'])->latest('id'))
            ->columns([
                TextColumn::make('shift.shift_code')
                    ->label(__('panel.resources.validations.fields.shift'))
                    ->searchable(),
                TextColumn::make('decision')
                    ->label(__('panel.resources.validations.fields.decision'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('panel.validation.decisions.' . $state)),
                TextColumn::make('reviewer.name')
                    ->label(__('panel.resources.validations.fields.reviewed_by'))
                    ->placeholder(__('panel.common.na')),
                TextColumn::make('reviewed_at')
                    ->label(__('panel.resources.validations.fields.reviewed_at'))
                    ->dateTime()
                    ->placeholder(__('panel.common.na')),
                TextColumn::make('notes')
                    ->label(__('panel.resources.validations.fields.notes'))
                    ->limit(60)
                    ->wrap()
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
