<?php

namespace App\Filament\Resources\Permissions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PermissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')
                    ->label(__('panel.resources.permissions.fields.label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('panel.resources.permissions.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('module')
                    ->label(__('panel.resources.permissions.fields.module'))
                    ->badge()
                    ->sortable(),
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
