<?php

namespace App\Filament\Resources\WarehouseRequisitions\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WarehouseRequisitionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['requester', 'approver', 'purchaseRequests'])->latest('id'))
            ->columns([
                TextColumn::make('request_code')
                    ->label(__('panel.resources.warehouse.fields.request_code'))
                    ->searchable(),
                TextColumn::make('front_id')
                    ->label(__('panel.resources.warehouse.fields.front_id'))
                    ->searchable(),
                TextColumn::make('item_name')
                    ->label(__('panel.resources.warehouse.fields.item_name'))
                    ->searchable(),
                TextColumn::make('quantity')
                    ->label(__('panel.resources.warehouse.fields.quantity'))
                    ->numeric(),
                TextColumn::make('status')
                    ->label(__('panel.resources.warehouse.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('panel.resources.warehouse.statuses.' . $state)),
                TextColumn::make('purchase_requests_count')
                    ->label(__('panel.resources.warehouse.fields.purchase_requests_count'))
                    ->counts('purchaseRequests'),
                TextColumn::make('requester.name')
                    ->label(__('panel.resources.warehouse.fields.requested_by'))
                    ->placeholder(__('panel.common.na')),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('panel.resources.warehouse.actions.approve'))
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status === 'draft')
                    ->action(fn ($record) => $record->approve(auth()->id())),
                Action::make('dispatch')
                    ->label(__('panel.resources.warehouse.actions.dispatch'))
                    ->icon('heroicon-o-truck')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status === 'approved')
                    ->action(fn ($record) => $record->dispatch()),
                Action::make('receive')
                    ->label(__('panel.resources.warehouse.actions.receive'))
                    ->icon('heroicon-o-inbox-arrow-down')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status === 'dispatched')
                    ->action(fn ($record) => $record->receive()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
