<?php

namespace App\Filament\Resources\PayrollRateRules\Schemas;

use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PayrollRateRuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('front_id')
                ->label(__('panel.resources.payroll_rates.fields.front_id'))
                ->options(ShiftFront::query()->orderBy('label')->pluck('label', 'code')->all())
                ->searchable()
                ->native(false),
            Select::make('crew_code')
                ->label(__('panel.resources.payroll_rates.fields.crew_code'))
                ->options(ShiftCrew::query()->orderBy('label')->pluck('label', 'code')->all())
                ->searchable()
                ->native(false),
            TextInput::make('metric_type')
                ->label(__('panel.resources.payroll_rates.fields.metric_type'))
                ->required()
                ->maxLength(60),
            TextInput::make('unit')
                ->label(__('panel.resources.payroll_rates.fields.unit'))
                ->maxLength(20),
            TextInput::make('rate')
                ->label(__('panel.resources.payroll_rates.fields.rate'))
                ->numeric()
                ->required(),
            TextInput::make('crew_bonus')
                ->label(__('panel.resources.payroll_rates.fields.crew_bonus'))
                ->numeric()
                ->default(0),
            Toggle::make('is_active')
                ->label(__('panel.resources.payroll_rates.fields.is_active'))
                ->default(true)
                ->required(),
        ]);
    }
}
