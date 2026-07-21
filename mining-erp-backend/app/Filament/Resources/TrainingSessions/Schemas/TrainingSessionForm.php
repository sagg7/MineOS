<?php

namespace App\Filament\Resources\TrainingSessions\Schemas;

use App\Models\Employee;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TrainingSessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('training_type')->label(__('panel.resources.training_sessions.fields.training_type'))->required(),
            TextInput::make('title')->label(__('panel.resources.training_sessions.fields.title'))->required(),
            DateTimePicker::make('started_at')->label(__('panel.resources.training_sessions.fields.started_at')),
            DateTimePicker::make('ended_at')->label(__('panel.resources.training_sessions.fields.ended_at')),
            Toggle::make('is_onboarding')->label(__('panel.resources.training_sessions.fields.is_onboarding')),
            Select::make('attendees')
                ->label(__('panel.resources.training_sessions.fields.attendees'))
                ->relationship('attendees', 'full_name')
                ->multiple()
                ->preload()
                ->searchable()
                ->helperText(__('panel.resources.training_sessions.hints.attendees'))
                ->columnSpanFull(),
            FileUpload::make('evidence_path')
                ->label(__('panel.resources.training_sessions.fields.evidence_path'))
                ->directory('training-sessions')
                ->disk('public')
                ->image()
                ->openable()
                ->downloadable()
                ->imagePreviewHeight('180')
                ->required()
                ->helperText(__('panel.resources.training_sessions.hints.evidence_path')),
            Textarea::make('notes')->label(__('panel.resources.training_sessions.fields.notes'))->columnSpanFull(),
        ]);
    }
}
