<?php

namespace App\Filament\Resources\PayrollRuns\Schemas;

use App\Modules\Payments\Models\PayrollPeriod;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PayrollRunForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('payroll_period_id')
                ->label(__('panel.resources.payroll_runs.fields.period'))
                ->options(PayrollPeriod::query()->orderByDesc('id')->pluck('name', 'id')->all())
                ->searchable(),
            Select::make('status')
                ->label(__('panel.resources.payroll_runs.fields.status'))
                ->options([
                    'draft' => __('panel.resources.payroll_runs.statuses.draft'),
                    'pending_direction' => __('panel.resources.payroll_runs.statuses.pending_direction'),
                    'authorized' => __('panel.resources.payroll_runs.statuses.authorized'),
                ])
                ->required(),
            TextInput::make('project_code')->label(__('panel.resources.payroll_runs.fields.project_code'))->maxLength(80),
        ]);
    }
}
