<?php

namespace App\Filament\Resources\Employees\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class TrainingSessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'trainingSessions';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('training_type')
                    ->label(__('panel.resources.training_sessions.fields.training_type'))
                    ->badge(),
                TextColumn::make('title')
                    ->label(__('panel.resources.training_sessions.fields.title'))
                    ->searchable(),
                IconColumn::make('is_onboarding')
                    ->label(__('panel.resources.training_sessions.fields.is_onboarding'))
                    ->boolean(),
                TextColumn::make('pivot.status')
                    ->label(__('panel.common.status'))
                    ->badge(),
                TextColumn::make('pivot.recorded_at')
                    ->label(__('panel.resources.training_sessions.fields.recorded_at'))
                    ->dateTime()
                    ->placeholder(__('panel.common.na')),
            ])
            ->headerActions([
                AttachAction::make()
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                DetachAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                ]),
            ]);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('panel.resources.training_sessions.plural');
    }
}
