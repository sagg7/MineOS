<?php

namespace App\Filament\Resources\ShiftEvidences\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShiftEvidencesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['shift', 'incident', 'uploader'])->latest('id'))
            ->columns([
                TextColumn::make('shift.shift_code')
                    ->label(__('panel.resources.evidences.fields.shift'))
                    ->searchable(),
                TextColumn::make('file_name')
                    ->label(__('panel.resources.evidences.fields.file_name'))
                    ->searchable(),
                TextColumn::make('incident.category')
                    ->label(__('panel.resources.evidences.fields.incident'))
                    ->placeholder(__('panel.common.na')),
                TextColumn::make('mime_type')
                    ->label(__('panel.resources.evidences.fields.mime_type'))
                    ->placeholder(__('panel.common.na')),
                TextColumn::make('size_bytes')
                    ->label(__('panel.resources.evidences.fields.size_bytes'))
                    ->numeric(),
                TextColumn::make('uploader.name')
                    ->label(__('panel.resources.evidences.fields.uploaded_by'))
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
