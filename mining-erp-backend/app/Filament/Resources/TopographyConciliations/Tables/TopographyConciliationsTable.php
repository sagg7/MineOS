<?php

namespace App\Filament\Resources\TopographyConciliations\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TopographyConciliationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('shift')->withCount('shifts')->latest('id'))
            ->columns([
                TextColumn::make('front_id')->label(__('panel.resources.topography.fields.front_id'))->searchable(),
                TextColumn::make('shift.shift_code')->label(__('panel.resources.topography.fields.shift'))->placeholder(__('panel.common.na')),
                TextColumn::make('shifts_count')->label(__('panel.resources.topography.fields.related_shifts_count'))->numeric(),
                TextColumn::make('measured_at')->label(__('panel.resources.topography.fields.measured_at'))->dateTime()->placeholder(__('panel.common.na')),
                TextColumn::make('difference_volume')->label(__('panel.resources.topography.fields.difference_volume'))->numeric(),
                TextColumn::make('status')
                    ->label(__('panel.resources.topography.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('panel.resources.topography.statuses.'.$state)),
                IconColumn::make('evidence_path')
                    ->label(__('panel.resources.topography.fields.evidence_path'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => filled($record->evidence_path)),
                TextColumn::make('survey_reference')
                    ->label(__('panel.resources.topography.fields.survey_reference'))
                    ->placeholder(__('panel.common.na')),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
