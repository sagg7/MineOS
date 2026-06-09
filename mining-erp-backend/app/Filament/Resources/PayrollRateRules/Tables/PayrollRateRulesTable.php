<?php

namespace App\Filament\Resources\PayrollRateRules\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PayrollRateRulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->latest('id'))
            ->columns([
                TextColumn::make('front_id')->label(__('panel.resources.payroll_rates.fields.front_id'))->placeholder(__('panel.common.all')),
                TextColumn::make('crew_code')->label(__('panel.resources.payroll_rates.fields.crew_code'))->placeholder(__('panel.common.all')),
                TextColumn::make('metric_type')->label(__('panel.resources.payroll_rates.fields.metric_type'))->searchable(),
                TextColumn::make('unit')->label(__('panel.resources.payroll_rates.fields.unit'))->placeholder(__('panel.common.na')),
                TextColumn::make('rate')->label(__('panel.resources.payroll_rates.fields.rate'))->money('MXN'),
                TextColumn::make('crew_bonus')->label(__('panel.resources.payroll_rates.fields.crew_bonus'))->money('MXN'),
                IconColumn::make('is_active')->label(__('panel.resources.payroll_rates.fields.is_active'))->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
