<?php

namespace App\Filament\Resources\BlastingReports\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BlastingReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['shift', 'recorder'])->latest('id'))
            ->columns([
                TextColumn::make('shift.shift_code')
                    ->label(__('panel.resources.blasting_reports.fields.shift'))
                    ->searchable(),
                TextColumn::make('blast_hole_type')
                    ->label(__('panel.resources.blasting_reports.fields.blast_hole_type'))
                    ->searchable(),
                TextColumn::make('blast_hole_count')
                    ->label(__('panel.resources.blasting_reports.fields.blast_hole_count'))
                    ->numeric(),
                TextColumn::make('loaded_hole_count')
                    ->label(__('panel.resources.blasting_reports.fields.loaded_hole_count'))
                    ->numeric(),
                IconColumn::make('fired')
                    ->label(__('panel.resources.blasting_reports.fields.fired'))
                    ->boolean(),
                TextColumn::make('recorder.name')
                    ->label(__('panel.resources.blasting_reports.fields.recorded_by'))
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
