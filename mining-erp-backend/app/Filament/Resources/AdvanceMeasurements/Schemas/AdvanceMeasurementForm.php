<?php

namespace App\Filament\Resources\AdvanceMeasurements\Schemas;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AdvanceMeasurementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('shift_id')
                    ->label(__('panel.resources.advance_measurements.fields.shift'))
                    ->options(Shift::query()->orderByDesc('id')->pluck('shift_code', 'id')->all())
                    ->searchable()
                    ->required(),
                Select::make('captured_for_shift_id')
                    ->label(__('panel.resources.advance_measurements.fields.captured_for_shift'))
                    ->options(Shift::query()->orderByDesc('id')->pluck('shift_code', 'id')->all())
                    ->searchable(),
                Select::make('front_id')
                    ->label(__('panel.resources.advance_measurements.fields.front_id'))
                    ->options(ShiftFront::query()->orderBy('label')->pluck('label', 'code')->all())
                    ->searchable()
                    ->required(),
                Select::make('crew_code')
                    ->label(__('panel.resources.advance_measurements.fields.crew_code'))
                    ->options(ShiftCrew::query()->orderBy('label')->pluck('label', 'code')->all())
                    ->searchable(),
                DateTimePicker::make('measured_at')
                    ->label(__('panel.resources.advance_measurements.fields.measured_at'))
                    ->seconds(false)
                    ->required(),
                TextInput::make('advance_meters')
                    ->label(__('panel.resources.advance_measurements.fields.advance_meters'))
                    ->numeric()
                    ->required(),
                TextInput::make('measured_volume')
                    ->label(__('panel.resources.advance_measurements.fields.measured_volume'))
                    ->numeric(),
                Textarea::make('comments')
                    ->label(__('panel.resources.advance_measurements.fields.comments'))
                    ->columnSpanFull(),
            ]);
    }
}
