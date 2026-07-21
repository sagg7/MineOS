<?php

namespace App\Filament\Resources\PayrollRuns\RelationManagers;

use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PayrollRunLinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('employee_id')
                ->label(__('panel.resources.payroll_run_lines.fields.employee'))
                ->options(User::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable(),
            TextInput::make('employee_name')
                ->label(__('panel.resources.payroll_run_lines.fields.employee_name'))
                ->required()
                ->maxLength(255),
            TextInput::make('base_amount')
                ->label(__('panel.resources.payroll_run_lines.fields.base_amount'))
                ->numeric()
                ->required(),
            TextInput::make('adjustment_amount')
                ->label(__('panel.resources.payroll_run_lines.fields.adjustment_amount'))
                ->numeric()
                ->required(),
            TextInput::make('final_amount')
                ->label(__('panel.resources.payroll_run_lines.fields.final_amount'))
                ->numeric()
                ->readOnly(),
            Textarea::make('calculation_context')
                ->label(__('panel.resources.payroll_run_lines.fields.calculation_context'))
                ->columnSpanFull(),
            Repeater::make('bonuses')
                ->relationship()
                ->label(__('panel.resources.payroll_bonuses.plural'))
                ->schema([
                    TextInput::make('title')
                        ->label(__('panel.resources.payroll_bonuses.fields.title'))
                        ->required()
                        ->maxLength(255),
                    TextInput::make('amount')
                        ->label(__('panel.resources.payroll_bonuses.fields.amount'))
                        ->numeric()
                        ->required(),
                    Textarea::make('justification')
                        ->label(__('panel.resources.payroll_bonuses.fields.justification'))
                        ->required()
                        ->columnSpanFull(),
                ])
                ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => [
                    ...$data,
                    'created_by' => auth()->id(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee_name')
                    ->label(__('panel.resources.payroll_run_lines.fields.employee_name'))
                    ->searchable(),
                TextColumn::make('base_amount')
                    ->label(__('panel.resources.payroll_run_lines.fields.base_amount'))
                    ->money('MXN'),
                TextColumn::make('bonus_amount')
                    ->label(__('panel.resources.payroll_run_lines.fields.bonus_amount'))
                    ->money('MXN'),
                TextColumn::make('final_amount')
                    ->label(__('panel.resources.payroll_run_lines.fields.final_amount'))
                    ->money('MXN'),
                IconColumn::make('acknowledgement.status')
                    ->label(__('panel.resources.payroll_acknowledgements.fields.status'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->acknowledgement?->status === 'signed'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('panel.resources.payroll_run_lines.plural');
    }
}
