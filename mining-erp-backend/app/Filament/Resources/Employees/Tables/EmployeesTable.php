<?php

namespace App\Filament\Resources\Employees\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee_code')->label(__('panel.resources.employees.fields.employee_code'))->searchable(),
                TextColumn::make('full_name')->label(__('panel.resources.employees.fields.full_name'))->searchable(),
                TextColumn::make('project_code')->label(__('panel.resources.employees.fields.project_code'))->placeholder(__('panel.common.na')),
                TextColumn::make('status')->label(__('panel.resources.employees.fields.status'))->badge(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
