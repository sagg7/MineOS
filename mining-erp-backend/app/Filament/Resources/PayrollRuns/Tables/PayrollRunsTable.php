<?php

namespace App\Filament\Resources\PayrollRuns\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PayrollRunsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('period')->withCount('lines')->latest('id'))
            ->columns([
                TextColumn::make('id')->label('ID'),
                TextColumn::make('period.name')->label(__('panel.resources.payroll_runs.fields.period'))->placeholder(__('panel.common.na')),
                TextColumn::make('status')->label(__('panel.resources.payroll_runs.fields.status'))->badge(),
                TextColumn::make('project_code')->label(__('panel.resources.payroll_runs.fields.project_code'))->placeholder(__('panel.common.na')),
                TextColumn::make('lines_count')->label(__('panel.resources.payroll_runs.fields.lines_count'))->numeric(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
