<?php

namespace App\Filament\Resources\ShiftSegments\Schemas;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ShiftSegmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('shift_id')
                    ->label(__('panel.resources.shift_segments.fields.shift'))
                    ->options(Shift::query()->orderByDesc('id')->pluck('shift_code', 'id')->all())
                    ->searchable()
                    ->required(),
                TextInput::make('sequence')
                    ->label(__('panel.resources.shift_segments.fields.sequence'))
                    ->numeric()
                    ->required(),
                Select::make('front_id')
                    ->label(__('panel.resources.shift_segments.fields.front_id'))
                    ->options(ShiftFront::query()->orderBy('label')->pluck('label', 'code')->all())
                    ->searchable()
                    ->required(),
                Select::make('crew_code')
                    ->label(__('panel.resources.shift_segments.fields.crew_code'))
                    ->options(ShiftCrew::query()->orderBy('label')->pluck('label', 'code')->all())
                    ->searchable()
                    ->required(),
                DateTimePicker::make('started_at')
                    ->label(__('panel.resources.shift_segments.fields.started_at'))
                    ->seconds(false),
                DateTimePicker::make('ended_at')
                    ->label(__('panel.resources.shift_segments.fields.ended_at'))
                    ->seconds(false),
                Textarea::make('notes')
                    ->label(__('panel.resources.shift_segments.fields.notes'))
                    ->columnSpanFull(),
            ]);
    }
}
