<?php

namespace App\Filament\Resources\EmployeeDocuments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeeDocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.full_name')
                    ->label(__('panel.resources.employee_documents.fields.employee'))
                    ->searchable(),
                TextColumn::make('document_type')
                    ->label(__('panel.resources.employee_documents.fields.document_type'))
                    ->badge(),
                TextColumn::make('title')
                    ->label(__('panel.resources.employee_documents.fields.title'))
                    ->searchable(),
                IconColumn::make('stored_path')
                    ->label(__('panel.resources.employee_documents.fields.file_attached'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => filled($record->stored_path)),
                TextColumn::make('documented_at')
                    ->label(__('panel.resources.employee_documents.fields.documented_at'))
                    ->dateTime(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
