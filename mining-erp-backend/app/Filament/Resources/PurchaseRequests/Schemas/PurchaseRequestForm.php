<?php

namespace App\Filament\Resources\PurchaseRequests\Schemas;

use App\Modules\Warehouse\Models\WarehouseRequisition;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PurchaseRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('warehouse_requisition_id')
                ->label(__('panel.resources.purchases.fields.warehouse_requisition'))
                ->options(WarehouseRequisition::query()->where('status', 'approved')->orderByDesc('id')->pluck('request_code', 'id')->all())
                ->searchable()
                ->native(false)
                ->live()
                ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                    $requisition = filled($state) ? WarehouseRequisition::query()->find($state) : null;
                    if (! $requisition) {
                        return;
                    }

                    $set('item_name', $get('item_name') ?: $requisition->item_name);
                    $set('quantity', $get('quantity') ?: $requisition->quantity);
                    $set('unit', $get('unit') ?: $requisition->unit);
                    $set('needed_on', $get('needed_on') ?: optional($requisition->required_on)?->format('Y-m-d'));
                }),
            TextInput::make('request_code')
                ->label(__('panel.resources.purchases.fields.request_code'))
                ->disabled()
                ->dehydrated(false)
                ->placeholder('COMP-YYYYMMDD-0001'),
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
                ->minValue(0.01)
                ->live()
                ->afterStateUpdated(fn ($state, Get $get, Set $set) => $set('estimated_total', round((float) $state * (float) $get('unit_price'), 2)))
                ->required(),
            TextInput::make('unit_price')
                ->label(__('panel.resources.purchases.fields.unit_price'))
                ->numeric()
                ->minValue(0)
                ->default(0)
                ->live()
                ->afterStateUpdated(fn ($state, Get $get, Set $set) => $set('estimated_total', round((float) $get('quantity') * (float) $state, 2))),
            TextInput::make('estimated_total')
                ->label(__('panel.resources.purchases.fields.estimated_total'))
                ->numeric()
                ->readOnly(),
            Placeholder::make('workflow_blocker')
                ->label(__('panel.resources.purchases.fields.workflow_blocker'))
                ->content(function (Get $get): string {
                    $total = round((float) ($get('quantity') ?? 0) * (float) ($get('unit_price') ?? 0), 2);

                    return $total >= 25000
                        ? __('panel.resources.purchases.hints.management_gate')
                        : __('panel.resources.purchases.hints.standard_flow');
                }),
            TextInput::make('unit')
                ->label(__('panel.resources.purchases.fields.unit'))
                ->required()
                ->maxLength(20),
            Hidden::make('status')->default('pending'),
            DatePicker::make('needed_on')
                ->label(__('panel.resources.purchases.fields.needed_on'))
                ->required(),
            Textarea::make('notes')
                ->label(__('panel.resources.purchases.fields.notes'))
                ->columnSpanFull(),
        ]);
    }
}