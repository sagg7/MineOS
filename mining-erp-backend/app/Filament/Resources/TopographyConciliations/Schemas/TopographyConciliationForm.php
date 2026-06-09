<?php

namespace App\Filament\Resources\TopographyConciliations\Schemas;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftFront;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TopographyConciliationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('shift_id')
                ->label(__('panel.resources.topography.fields.shift'))
                ->options(Shift::query()->orderByDesc('id')->pluck('shift_code', 'id')->all())
                ->searchable()
                ->live()
                ->afterStateUpdated(function (?string $state, Set $set): void {
                    if (blank($state)) {
                        return;
                    }

                    $shift = Shift::query()->find($state);

                    if (! $shift) {
                        return;
                    }

                    $set('front_id', $shift->front_id);
                }),
            Select::make('front_id')
                ->label(__('panel.resources.topography.fields.front_id'))
                ->options(ShiftFront::query()->orderBy('label')->pluck('label', 'code')->all())
                ->searchable()
                ->required()
                ->native(false),
            DatePicker::make('measured_on')
                ->label(__('panel.resources.topography.fields.measured_on'))
                ->required(),
            TextInput::make('measured_volume')
                ->label(__('panel.resources.topography.fields.measured_volume'))
                ->numeric()
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, Get $get, Set $set) => $set('difference_volume', round((float) $state - (float) ($get('reported_volume') ?? 0), 2)))
                ->required(),
            TextInput::make('reported_volume')
                ->label(__('panel.resources.topography.fields.reported_volume'))
                ->numeric()
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, Get $get, Set $set) => $set('difference_volume', round((float) ($get('measured_volume') ?? 0) - (float) $state, 2)))
                ->required(),
            TextInput::make('difference_volume')
                ->label(__('panel.resources.topography.fields.difference_volume'))
                ->numeric()
                ->readOnly()
                ->required(),
            Select::make('status')
                ->label(__('panel.resources.topography.fields.status'))
                ->options([
                    'pending' => __('panel.resources.topography.statuses.pending'),
                    'conciliated' => __('panel.resources.topography.statuses.conciliated'),
                ])
                ->required(),
            TextInput::make('survey_reference')
                ->label(__('panel.resources.topography.fields.survey_reference'))
                ->maxLength(120),
            TextInput::make('responsible_name')
                ->label(__('panel.resources.topography.fields.responsible_name'))
                ->required()
                ->maxLength(255),
            Textarea::make('difference_reason')
                ->label(__('panel.resources.topography.fields.difference_reason'))
                ->columnSpanFull(),
            Textarea::make('evidence_notes')
                ->label(__('panel.resources.topography.fields.evidence_notes'))
                ->columnSpanFull(),
        ]);
    }
}
