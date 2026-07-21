<?php

namespace App\Filament\Resources\TrainingSessions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrainingSessionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('training_type')->label(__('panel.resources.training_sessions.fields.training_type'))->searchable(),
                TextColumn::make('title')->label(__('panel.resources.training_sessions.fields.title'))->searchable(),
                IconColumn::make('is_onboarding')->label(__('panel.resources.training_sessions.fields.is_onboarding'))->boolean(),
                TextColumn::make('attendees_count')->label(__('panel.resources.training_sessions.fields.attendees_count'))->counts('attendees'),
                IconColumn::make('evidence_path')
                    ->label(__('panel.resources.training_sessions.fields.evidence_path'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => filled($record->evidence_path)),
                TextColumn::make('started_at')->label(__('panel.resources.training_sessions.fields.started_at'))->dateTime(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
