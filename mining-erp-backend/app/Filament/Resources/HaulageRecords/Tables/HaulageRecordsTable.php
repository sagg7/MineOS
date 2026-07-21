<?php

namespace App\Filament\Resources\HaulageRecords\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HaulageRecordsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['shift', 'recorder'])->withCount('lines')->latest('id'))
            ->columns([
                TextColumn::make('shift.shift_code')
                    ->label(__('panel.resources.haulage_records.fields.shift'))
                    ->searchable(),
                TextColumn::make('equipment_type')
                    ->label(__('panel.resources.haulage_records.fields.equipment_type'))
                    ->formatStateUsing(fn (string $state): string => __('panel.resources.haulage_records.equipment_types.'.$state)),
                TextColumn::make('operator_name')
                    ->label(__('panel.resources.haulage_records.fields.operator_name'))
                    ->searchable(),
                TextColumn::make('front_id')
                    ->label(__('panel.resources.haulage_records.fields.front_id'))
                    ->searchable(),
                TextColumn::make('lines_count')
                    ->label(__('panel.resources.haulage_records.fields.lines'))
                    ->numeric(),
                TextColumn::make('recorder.name')
                    ->label(__('panel.resources.haulage_records.fields.recorded_by'))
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
