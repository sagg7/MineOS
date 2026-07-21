<?php

namespace App\Filament\Resources\SafetyTalks\Schemas;

use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SafetyTalkForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('talk_date')->label(__('panel.resources.safety_talks.fields.talk_date'))->required(),
            TextInput::make('topic')->label(__('panel.resources.safety_talks.fields.topic'))->required(),
            Textarea::make('summary')->label(__('panel.resources.safety_talks.fields.summary'))->columnSpanFull(),
            FileUpload::make('evidence_path')
                ->label(__('panel.resources.safety_talks.fields.evidence_path'))
                ->directory('safety-talks')
                ->disk('public')
                ->image()
                ->openable()
                ->downloadable()
                ->imagePreviewHeight('180')
                ->required()
                ->helperText(__('panel.resources.safety_talks.hints.evidence_path')),
            Select::make('front_responsible_id')->label(__('panel.resources.safety_talks.fields.front_responsible'))->options(User::query()->orderBy('name')->pluck('name', 'id')->all())->searchable(),
        ]);
    }
}
