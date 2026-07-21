<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')->label(__('panel.resources.employees.fields.user'))->options(User::query()->orderBy('name')->pluck('name', 'id')->all())->searchable(),
            TextInput::make('employee_code')->label(__('panel.resources.employees.fields.employee_code'))->required()->maxLength(60),
            TextInput::make('full_name')->label(__('panel.resources.employees.fields.full_name'))->required(),
            TextInput::make('phone')->label(__('panel.resources.employees.fields.phone'))->maxLength(40),
            TextInput::make('project_code')->label(__('panel.resources.employees.fields.project_code'))->maxLength(80),
            TextInput::make('status')->label(__('panel.resources.employees.fields.status'))->required()->maxLength(40),
            DateTimePicker::make('hired_at')->label(__('panel.resources.employees.fields.hired_at')),
        ]);
    }
}
