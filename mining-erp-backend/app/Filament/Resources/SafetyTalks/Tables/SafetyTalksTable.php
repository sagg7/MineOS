<?php

namespace App\Filament\Resources\SafetyTalks\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SafetyTalksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('talk_date')->label(__('panel.resources.safety_talks.fields.talk_date'))->date(),
                TextColumn::make('topic')->label(__('panel.resources.safety_talks.fields.topic'))->searchable(),
                IconColumn::make('evidence_path')
                    ->label(__('panel.resources.safety_talks.fields.evidence_path'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => filled($record->evidence_path)),
                TextColumn::make('frontResponsible.name')->label(__('panel.resources.safety_talks.fields.front_responsible'))->placeholder(__('panel.common.na')),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
