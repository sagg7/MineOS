<?php

namespace App\Filament\Resources\PayrollAcknowledgements\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PayrollAcknowledgementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('line.run', 'line.shift')->latest('id'))
            ->columns([
                TextColumn::make('line.run.id')
                    ->label(__('panel.resources.payroll_acknowledgements.fields.run'))
                    ->prefix('#'),
                TextColumn::make('line.employee_name')
                    ->label(__('panel.resources.payroll_acknowledgements.fields.employee_name'))
                    ->searchable(),
                TextColumn::make('line.shift.front_id')
                    ->label(__('panel.resources.payroll_acknowledgements.fields.front'))
                    ->placeholder(__('panel.common.na')),
                TextColumn::make('status')
                    ->label(__('panel.resources.payroll_acknowledgements.fields.state'))
                    ->badge(),
                TextColumn::make('reminder_count')
                    ->label(__('panel.resources.payroll_acknowledgements.fields.reminder_count'))
                    ->numeric(),
                TextColumn::make('delivered_at')
                    ->label(__('panel.resources.payroll_acknowledgements.fields.delivered_at'))
                    ->dateTime(),
                TextColumn::make('signed_at')
                    ->label(__('panel.resources.payroll_acknowledgements.fields.signed_at'))
                    ->dateTime(),
            ])
            ->recordActions([
                Action::make('remind')
                    ->label(__('panel.resources.payroll_acknowledgements.actions.remind'))
                    ->icon('heroicon-o-bell')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status !== 'signed')
                    ->action(fn ($record) => $record->remind()),
                Action::make('markSigned')
                    ->label(__('panel.resources.payroll_acknowledgements.actions.mark_signed'))
                    ->icon('heroicon-o-check-badge')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status !== 'signed')
                    ->action(fn ($record) => $record->sign(request()->ip(), request()->userAgent())),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
