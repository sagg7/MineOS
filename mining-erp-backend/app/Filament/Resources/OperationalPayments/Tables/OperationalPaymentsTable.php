<?php

namespace App\Filament\Resources\OperationalPayments\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OperationalPaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['shift', 'approver'])->latest('id'))
            ->columns([
                TextColumn::make('employee_name')->label(__('panel.resources.payments.fields.employee_name'))->searchable(),
                TextColumn::make('concept')->label(__('panel.resources.payments.fields.concept'))->searchable(),
                TextColumn::make('shift.shift_code')->label(__('panel.resources.payments.fields.shift'))->placeholder(__('panel.common.na')),
                TextColumn::make('front_id')->label(__('panel.resources.payments.fields.front_id'))->placeholder(__('panel.common.na')),
                TextColumn::make('final_amount')->label(__('panel.resources.payments.fields.final_amount'))->money('MXN'),
                TextColumn::make('status')
                    ->label(__('panel.resources.payments.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('panel.resources.payments.statuses.' . $state)),
                TextColumn::make('calculated_on')->label(__('panel.resources.payments.fields.calculated_on'))->date()->placeholder(__('panel.common.na')),
            ])
            ->recordActions([
                Action::make('recalculate')
                    ->label(__('panel.resources.payments.actions.recalculate'))
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn ($record): bool => filled($record->shift_id))
                    ->action(fn ($record) => $record->recalculateFromShift()),
                Action::make('approve')
                    ->label(__('panel.resources.payments.actions.approve'))
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status !== 'approved')
                    ->action(fn ($record) => $record->approve(auth()->id())),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
