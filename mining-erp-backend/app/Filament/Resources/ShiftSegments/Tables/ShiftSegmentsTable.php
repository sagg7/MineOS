<?php

namespace App\Filament\Resources\ShiftSegments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShiftSegmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['shift', 'creator'])->latest('id'))
            ->columns([
                TextColumn::make('shift.shift_code')
                    ->label(__('panel.resources.shift_segments.fields.shift'))
                    ->searchable(),
                TextColumn::make('sequence')
                    ->label(__('panel.resources.shift_segments.fields.sequence'))
                    ->sortable(),
                TextColumn::make('front_id')
                    ->label(__('panel.resources.shift_segments.fields.front_id'))
                    ->searchable(),
                TextColumn::make('crew_code')
                    ->label(__('panel.resources.shift_segments.fields.crew_code'))
                    ->searchable(),
                TextColumn::make('started_at')
                    ->label(__('panel.resources.shift_segments.fields.started_at'))
                    ->dateTime(),
                TextColumn::make('creator.name')
                    ->label(__('panel.resources.shift_segments.fields.created_by'))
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
