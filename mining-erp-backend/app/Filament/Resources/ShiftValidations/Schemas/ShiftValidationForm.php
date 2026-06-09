<?php

namespace App\Filament\Resources\ShiftValidations\Schemas;

use App\Models\User;
use App\Modules\Operations\Models\Shift;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ShiftValidationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('shift_id')
                    ->label(__('panel.resources.validations.fields.shift'))
                    ->options(Shift::query()->orderByDesc('id')->pluck('shift_code', 'id')->all())
                    ->searchable()
                    ->required()
                    ->unique(ignoreRecord: true),
                Select::make('decision')
                    ->label(__('panel.resources.validations.fields.decision'))
                    ->options([
                        'pending' => __('panel.validation.decisions.pending'),
                        'approved' => __('panel.validation.decisions.approved'),
                        'rework' => __('panel.validation.decisions.rework'),
                    ])
                    ->required(),
                Select::make('reviewed_by')
                    ->label(__('panel.resources.validations.fields.reviewed_by'))
                    ->options(User::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                DateTimePicker::make('reviewed_at')
                    ->label(__('panel.resources.validations.fields.reviewed_at')),
                Textarea::make('notes')
                    ->label(__('panel.resources.validations.fields.notes'))
                    ->columnSpanFull(),
            ]);
    }
}
