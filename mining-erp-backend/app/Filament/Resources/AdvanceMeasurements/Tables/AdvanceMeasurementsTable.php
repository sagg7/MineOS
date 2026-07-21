<?php

namespace App\Filament\Resources\AdvanceMeasurements\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AdvanceMeasurementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['shift', 'capturedForShift', 'recorder'])->latest('id'))
            ->columns([
                TextColumn::make('shift.shift_code')
                    ->label(__('panel.resources.advance_measurements.fields.shift'))
                    ->searchable(),
                TextColumn::make('capturedForShift.shift_code')
                    ->label(__('panel.resources.advance_measurements.fields.captured_for_shift'))
                    ->placeholder(__('panel.common.na'))
                    ->searchable(),
                TextColumn::make('front_id')
                    ->label(__('panel.resources.advance_measurements.fields.front_id'))
                    ->searchable(),
                TextColumn::make('advance_meters')
                    ->label(__('panel.resources.advance_measurements.fields.advance_meters'))
                    ->numeric(decimalPlaces: 2),
                TextColumn::make('measured_volume')
                    ->label(__('panel.resources.advance_measurements.fields.measured_volume'))
                    ->numeric(decimalPlaces: 2),
                TextColumn::make('measured_at')
                    ->label(__('panel.resources.advance_measurements.fields.measured_at'))
                    ->dateTime(),
                TextColumn::make('recorder.name')
                    ->label(__('panel.resources.advance_measurements.fields.recorded_by'))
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
