<?php

namespace App\Filament\Resources\EnvironmentalFindings\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EnvironmentalFindingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('reporter')->latest('id'))
            ->columns([
                TextColumn::make('front_id')
                    ->label(__('panel.resources.environment.fields.front_id'))
                    ->searchable(),
                TextColumn::make('finding_type')
                    ->label(__('panel.resources.environment.fields.finding_type'))
                    ->searchable(),
                TextColumn::make('severity')
                    ->label(__('panel.resources.environment.fields.severity'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('panel.resources.environment.severities.' . $state)),
                TextColumn::make('status')
                    ->label(__('panel.resources.environment.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('panel.resources.environment.statuses.' . $state)),
                TextColumn::make('permit_reference')
                    ->label(__('panel.resources.environment.fields.permit_reference'))
                    ->placeholder(__('panel.common.na')),
                TextColumn::make('observed_on')
                    ->label(__('panel.resources.environment.fields.observed_on'))
                    ->date(),
                TextColumn::make('reporter.name')
                    ->label(__('panel.resources.environment.fields.reported_by'))
                    ->placeholder(__('panel.common.na')),
            ])
            ->recordActions([
                Action::make('close')
                    ->label(__('panel.resources.environment.actions.close'))
                    ->icon('heroicon-o-check-badge')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status !== 'closed')
                    ->action(fn ($record) => $record->closeFinding()),
                Action::make('reopen')
                    ->label(__('panel.resources.environment.actions.reopen'))
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->visible(fn ($record): bool => $record->status === 'closed')
                    ->action(fn ($record) => $record->reopen()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
