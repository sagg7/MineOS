<?php

namespace App\Filament\Resources\HaulageRecords\Schemas;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftFront;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class HaulageRecordForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('shift_id')
                    ->label(__('panel.resources.haulage_records.fields.shift'))
                    ->options(Shift::query()->orderByDesc('id')->pluck('shift_code', 'id')->all())
                    ->searchable()
                    ->required(),
                Select::make('equipment_type')
                    ->label(__('panel.resources.haulage_records.fields.equipment_type'))
                    ->options([
                        'scooptram' => __('panel.resources.haulage_records.equipment_types.scooptram'),
                        'low_profile' => __('panel.resources.haulage_records.equipment_types.low_profile'),
                    ])
                    ->required(),
                TextInput::make('operator_name')
                    ->label(__('panel.resources.haulage_records.fields.operator_name'))
                    ->required()
                    ->maxLength(255),
                Select::make('front_id')
                    ->label(__('panel.resources.haulage_records.fields.front_id'))
                    ->options(ShiftFront::query()->orderBy('label')->pluck('label', 'code')->all())
                    ->searchable()
                    ->required(),
                TextInput::make('bucket_count')
                    ->label(__('panel.resources.haulage_records.fields.bucket_count'))
                    ->numeric(),
                TextInput::make('trip_count')
                    ->label(__('panel.resources.haulage_records.fields.trip_count'))
                    ->numeric(),
                Textarea::make('notes')
                    ->label(__('panel.resources.haulage_records.fields.notes'))
                    ->columnSpanFull(),
                Repeater::make('lines')
                    ->label(__('panel.resources.haulage_records.fields.lines'))
                    ->relationship()
                    ->schema([
                        Select::make('origin_type')
                            ->label(__('panel.resources.haulage_records.fields.origin_type'))
                            ->options([
                                'front' => __('panel.resources.haulage_records.location_types.front'),
                                'yard' => __('panel.resources.haulage_records.location_types.yard'),
                                'truck' => __('panel.resources.haulage_records.location_types.truck'),
                            ])
                            ->required(),
                        TextInput::make('origin_reference')
                            ->label(__('panel.resources.haulage_records.fields.origin_reference'))
                            ->maxLength(120),
                        Select::make('destination_type')
                            ->label(__('panel.resources.haulage_records.fields.destination_type'))
                            ->options([
                                'front' => __('panel.resources.haulage_records.location_types.front'),
                                'yard' => __('panel.resources.haulage_records.location_types.yard'),
                                'truck' => __('panel.resources.haulage_records.location_types.truck'),
                            ])
                            ->required(),
                        TextInput::make('destination_reference')
                            ->label(__('panel.resources.haulage_records.fields.destination_reference'))
                            ->maxLength(120),
                        TextInput::make('trip_count')
                            ->label(__('panel.resources.haulage_records.fields.trip_count'))
                            ->numeric(),
                        TextInput::make('bucket_count')
                            ->label(__('panel.resources.haulage_records.fields.bucket_count'))
                            ->numeric(),
                    ])
                    ->columnSpanFull()
                    ->defaultItems(1),
            ]);
    }
}
