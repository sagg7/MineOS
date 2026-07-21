<?php

namespace App\Filament\Resources\Employees\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('document_type')
                ->label(__('panel.resources.employee_documents.fields.document_type'))
                ->required()
                ->maxLength(80),
            TextInput::make('title')
                ->label(__('panel.resources.employee_documents.fields.title'))
                ->required()
                ->maxLength(255),
            FileUpload::make('stored_path')
                ->label(__('panel.resources.employee_documents.fields.stored_path'))
                ->directory('employee-documents')
                ->disk('public')
                ->openable()
                ->downloadable()
                ->required()
                ->helperText(__('panel.resources.employee_documents.hints.stored_path')),
            TextInput::make('mime_type')
                ->label(__('panel.resources.employee_documents.fields.mime_type'))
                ->readOnly()
                ->maxLength(120),
            TextInput::make('size_bytes')
                ->label(__('panel.resources.employee_documents.fields.size_bytes'))
                ->readOnly()
                ->numeric(),
            DateTimePicker::make('documented_at')
                ->label(__('panel.resources.employee_documents.fields.documented_at'))
                ->default(now()),
            Textarea::make('notes')
                ->label(__('panel.resources.employee_documents.fields.notes'))
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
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
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(fn (array $data): array => [
                        ...$data,
                        'uploaded_by' => auth()->id(),
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('panel.resources.employee_documents.plural');
    }
}
