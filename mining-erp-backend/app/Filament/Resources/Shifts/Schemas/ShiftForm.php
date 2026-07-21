<?php

namespace App\Filament\Resources\Shifts\Schemas;

use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ShiftForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('shift_code')
                ->label(__('panel.resources.shifts.fields.shift_code'))
                ->disabled()
                ->dehydrated(false)
                ->placeholder('TUR-YYYYMMDD-0001'),
            Select::make('front_id')
                ->label(__('panel.resources.shifts.fields.front_id'))
                ->options(ShiftFront::query()->where('is_active', true)->orderBy('label')->pluck('label', 'code')->all())
                ->searchable()
                ->native(false)
                ->required(),
            Select::make('crew_name')
                ->label(__('panel.resources.shifts.fields.crew_name'))
                ->options(ShiftCrew::query()->where('is_active', true)->orderBy('label')->pluck('label', 'code')->all())
                ->searchable()
                ->native(false)
                ->required(),
            TextInput::make('supervisor_name')
                ->label(__('panel.resources.shifts.fields.supervisor_name'))
                ->default(fn (): ?string => auth()->user()?->name)
                ->readOnly()
                ->required(),
            Hidden::make('status')->default('open'),
            Textarea::make('notes')
                ->label(__('panel.resources.shifts.fields.notes'))
                ->columnSpanFull(),
        ]);
    }
}