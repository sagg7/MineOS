<?php

namespace App\Filament\Resources\ShiftIncidentCategories\Tables;

use App\Modules\Operations\Models\ShiftIncident;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ShiftIncidentCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('panel.common.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('label')
                    ->label(__('panel.common.label'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_sensitive_default')
                    ->boolean()
                    ->label(__('panel.resources.catalogs.incident_categories.sensitive')),
                TextColumn::make('usage')
                    ->label(__('panel.common.usage'))
                    ->state(fn ($record): int => ShiftIncident::query()->where('category', $record->code)->count()),
            ])
            ->filters([
                //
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
