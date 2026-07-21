<?php

namespace App\Filament\Resources\PurchaseRequests\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PurchaseRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['warehouseRequisition', 'requester', 'buyer'])->latest('id'))
            ->columns([
                TextColumn::make('request_code')
                    ->label(__('panel.resources.purchases.fields.request_code'))
                    ->searchable(),
                TextColumn::make('warehouseRequisition.request_code')
                    ->label(__('panel.resources.purchases.fields.warehouse_requisition'))
                    ->placeholder(__('panel.common.na')),
                TextColumn::make('vendor_name')
                    ->label(__('panel.resources.purchases.fields.vendor_name'))
                    ->searchable(),
                TextColumn::make('item_name')
                    ->label(__('panel.resources.purchases.fields.item_name'))
                    ->searchable(),
                TextColumn::make('estimated_total')
                    ->label(__('panel.resources.purchases.fields.estimated_total'))
                    ->money('MXN'),
                TextColumn::make('currentBlockerStage')
                    ->label(__('panel.resources.purchases.fields.workflow_blocker'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('panel.resources.purchases.blockers.'.$state)),
                TextColumn::make('status')
                    ->label(__('panel.resources.purchases.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('panel.resources.purchases.statuses.'.$state)),
                IconColumn::make('management_approved_at')
                    ->label(__('panel.resources.purchases.fields.management_approved'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => filled($record->management_approved_at)),
                TextColumn::make('buyer.name')
                    ->label(__('panel.resources.purchases.fields.buyer_user'))
                    ->placeholder(__('panel.common.na')),
                TextColumn::make('requester.name')
                    ->label(__('panel.resources.purchases.fields.requested_by'))
                    ->placeholder(__('panel.common.na')),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('panel.resources.purchases.actions.approve'))
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status === 'pending')
                    ->action(fn ($record) => $record->approve(auth()->id())),
                Action::make('order')
                    ->label(__('panel.resources.purchases.actions.order'))
                    ->icon('heroicon-o-shopping-cart')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status === 'approved')
                    ->action(fn ($record) => $record->order(auth()->id())),
                Action::make('approveManagement')
                    ->label(__('panel.resources.purchases.actions.approve_management'))
                    ->icon('heroicon-o-shield-check')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status === 'approved' && $record->requiresManagementApproval() && blank($record->management_approved_at))
                    ->action(fn ($record) => $record->approveManagement(auth()->id())),
                Action::make('receive')
                    ->label(__('panel.resources.purchases.actions.receive'))
                    ->icon('heroicon-o-inbox-arrow-down')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status === 'ordered')
                    ->action(fn ($record) => $record->receive()),
                Action::make('cancel')
                    ->label(__('panel.resources.purchases.actions.cancel'))
                    ->icon('heroicon-o-x-circle')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => in_array($record->status, ['pending', 'approved', 'ordered'], true))
                    ->action(fn ($record) => $record->cancel()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
