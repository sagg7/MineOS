<?php

namespace App\Filament\Resources\TopographyConciliations\Schemas;

use App\Modules\Operations\Models\ShiftFront;
use App\Modules\Topography\Models\TopographyConciliation;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class TopographyConciliationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('front_id')
                ->label(__('panel.resources.topography.fields.front_id'))
                ->options(ShiftFront::query()->orderBy('label')->pluck('label', 'code')->all())
                ->searchable()
                ->required()
                ->live()
                ->afterStateUpdated(function (?string $state, Set $set): void {
                    $shiftIds = TopographyConciliation::recommendedShiftIdsForFront($state);
                    $set('shift_ids', $shiftIds);
                    $set('shift_id', $shiftIds[0] ?? null);
                    $set('reported_volume', TopographyConciliation::calculateReportedVolumeForShifts($shiftIds));
                })
                ->native(false),
            Select::make('shift_ids')
                ->label(__('panel.resources.topography.fields.shifts'))
                ->helperText(__('panel.resources.topography.hints.auto_shift_selection'))
                ->options(fn (Get $get): array => TopographyConciliation::availableShiftOptions($get('front_id')))
                ->multiple()
                ->searchable()
                ->live()
                ->afterStateUpdated(function (?array $state, Set $set): void {
                    $shiftIds = TopographyConciliation::normalizeShiftIds($state ?? []);
                    $set('reported_volume', TopographyConciliation::calculateReportedVolumeForShifts($shiftIds));
                    $set('shift_id', $shiftIds[0] ?? null);
                }),
            TextInput::make('shift_id')
                ->dehydrated()
                ->hidden(),
            DateTimePicker::make('measured_at')
                ->label(__('panel.resources.topography.fields.measured_at'))
                ->seconds(false)
                ->helperText(__('panel.resources.topography.hints.measured_at'))
                ->required(),
            TextInput::make('measured_volume')
                ->label(__('panel.resources.topography.fields.measured_volume'))
                ->numeric()
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, Get $get, Set $set) => $set('difference_volume', round((float) $state - (float) ($get('reported_volume') ?? 0), 2)))
                ->required(),
            TextInput::make('reported_volume')
                ->label(__('panel.resources.topography.fields.reported_volume'))
                ->helperText(__('panel.resources.topography.hints.auto_reported_volume'))
                ->numeric()
                ->readOnly()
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
            FileUpload::make('evidence_path')
                ->label(__('panel.resources.topography.fields.evidence_path'))
                ->directory('topography-evidence')
                ->disk('public')
                ->openable()
                ->downloadable()
                ->imagePreviewHeight('180')
                ->helperText(__('panel.resources.topography.hints.evidence_path')),
            Textarea::make('evidence_notes')
                ->label(__('panel.resources.topography.fields.evidence_notes'))
                ->columnSpanFull(),
        ]);
    }
}
