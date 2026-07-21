<?php

namespace App\Filament\Resources\EmployeeDocuments\Schemas;

use App\Models\Employee;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EmployeeDocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('employee_id')
                ->label(__('panel.resources.employee_documents.fields.employee'))
                ->options(Employee::query()->orderBy('full_name')->pluck('full_name', 'id')->all())
                ->searchable()
                ->required(),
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
}
