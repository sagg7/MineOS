<?php

namespace App\Filament\Resources\PurchaseRequests\Schemas;

use App\Models\User;
use App\Modules\Warehouse\Models\WarehouseRequisition;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PurchaseRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('warehouse_requisition_id')
                ->label(__('panel.resources.purchases.fields.warehouse_requisition'))
                ->options(WarehouseRequisition::query()->orderByDesc('id')->pluck('request_code', 'id')->all())
                ->searchable()
                ->live()
                ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                    if (blank($state)) {
                        return;
                    }

                    $requisition = WarehouseRequisition::query()->find($state);

                    if (! $requisition) {
                        return;
                    }

                    $set('request_code', $get('request_code') ?: 'COMP-' . $requisition->request_code);
                    $set('item_name', $get('item_name') ?: $requisition->item_name);
                    $set('quantity', $get('quantity') ?: $requisition->quantity);
                    $set('unit', $get('unit') ?: $requisition->unit);
                    $set('needed_on', $get('needed_on') ?: optional($requisition->required_on)?->format('Y-m-d'));
                }),
            TextInput::make('request_code')
                ->label(__('panel.resources.purchases.fields.request_code'))
                ->required()
                ->maxLength(60),
            TextInput::make('vendor_name')
                ->label(__('panel.resources.purchases.fields.vendor_name'))
                ->required()
                ->maxLength(255),
            TextInput::make('item_name')
                ->label(__('panel.resources.purchases.fields.item_name'))
                ->required()
                ->maxLength(255),
            TextInput::make('quantity')
                ->label(__('panel.resources.purchases.fields.quantity'))
                ->numeric()
                ->required(),
            TextInput::make('unit')
                ->label(__('panel.resources.purchases.fields.unit'))
                ->required()
                ->maxLength(20),
            Select::make('status')
                ->label(__('panel.resources.purchases.fields.status'))
                ->options([
                    'pending' => __('panel.resources.purchases.statuses.pending'),
                    'approved' => __('panel.resources.purchases.statuses.approved'),
                    'ordered' => __('panel.resources.purchases.statuses.ordered'),
                    'received' => __('panel.resources.purchases.statuses.received'),
                    'cancelled' => __('panel.resources.purchases.statuses.cancelled'),
                ])
                ->live()
                ->required(),
            DatePicker::make('needed_on')
                ->label(__('panel.resources.purchases.fields.needed_on'))
                ->required(),
            Select::make('buyer_user_id')
                ->label(__('panel.resources.purchases.fields.buyer_user'))
                ->options(User::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable(),
            DatePicker::make('ordered_at')
                ->label(__('panel.resources.purchases.fields.ordered_at')),
            DatePicker::make('received_at')
                ->label(__('panel.resources.purchases.fields.received_at')),
            Textarea::make('notes')
                ->label(__('panel.resources.purchases.fields.notes'))
                ->required(fn ($get): bool => $get('status') === 'received')
                ->columnSpanFull(),
        ]);
    }
}
