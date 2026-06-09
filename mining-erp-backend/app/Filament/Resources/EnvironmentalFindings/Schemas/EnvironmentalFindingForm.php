<?php

namespace App\Filament\Resources\EnvironmentalFindings\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use App\Modules\Operations\Models\ShiftFront;
use Filament\Schemas\Schema;

class EnvironmentalFindingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('front_id')
                ->label(__('panel.resources.environment.fields.front_id'))
                ->options(ShiftFront::query()->orderBy('label')->pluck('label', 'code')->all())
                ->searchable()
                ->native(false)
                ->required(),
            TextInput::make('finding_type')
                ->label(__('panel.resources.environment.fields.finding_type'))
                ->required()
                ->maxLength(255),
            Select::make('severity')
                ->label(__('panel.resources.environment.fields.severity'))
                ->options([
                    'low' => __('panel.resources.environment.severities.low'),
                    'medium' => __('panel.resources.environment.severities.medium'),
                    'high' => __('panel.resources.environment.severities.high'),
                    'critical' => __('panel.resources.environment.severities.critical'),
                ])
                ->required(),
            Select::make('status')
                ->label(__('panel.resources.environment.fields.status'))
                ->options([
                    'open' => __('panel.resources.environment.statuses.open'),
                    'in_progress' => __('panel.resources.environment.statuses.in_progress'),
                    'closed' => __('panel.resources.environment.statuses.closed'),
                ])
                ->live()
                ->required(),
            TextInput::make('permit_reference')
                ->label(__('panel.resources.environment.fields.permit_reference'))
                ->maxLength(120),
            DatePicker::make('observed_on')
                ->label(__('panel.resources.environment.fields.observed_on'))
                ->required(),
            Textarea::make('description')
                ->label(__('panel.resources.environment.fields.description'))
                ->required()
                ->columnSpanFull(),
            Textarea::make('corrective_action')
                ->label(__('panel.resources.environment.fields.corrective_action'))
                ->required(fn ($get): bool => $get('status') === 'closed')
                ->columnSpanFull(),
            Textarea::make('evidence_notes')
                ->label(__('panel.resources.environment.fields.evidence_notes'))
                ->required(fn ($get): bool => $get('status') === 'closed')
                ->columnSpanFull(),
            DateTimePicker::make('closed_at')
                ->label(__('panel.resources.environment.fields.closed_at')),
        ]);
    }
}
