<?php

namespace App\Filament\Resources\WarehouseRequisitions\Schemas;

use App\Models\User;
use App\Modules\Operations\Models\ShiftFront;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class WarehouseRequisitionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('request_code')
                ->label(__('panel.resources.warehouse.fields.request_code'))
                ->required()
                ->maxLength(60),
            Select::make('front_id')
                ->label(__('panel.resources.warehouse.fields.front_id'))
                ->options(ShiftFront::query()->orderBy('label')->pluck('label', 'code')->all())
                ->searchable()
                ->native(false)
                ->required(),
            TextInput::make('item_name')
                ->label(__('panel.resources.warehouse.fields.item_name'))
                ->required()
                ->maxLength(255),
            TextInput::make('quantity')
                ->label(__('panel.resources.warehouse.fields.quantity'))
                ->numeric()
                ->required(),
            TextInput::make('unit')
                ->label(__('panel.resources.warehouse.fields.unit'))
                ->required()
                ->maxLength(20),
            Select::make('status')
                ->label(__('panel.resources.warehouse.fields.status'))
                ->options([
                    'draft' => __('panel.resources.warehouse.statuses.draft'),
                    'approved' => __('panel.resources.warehouse.statuses.approved'),
                    'dispatched' => __('panel.resources.warehouse.statuses.dispatched'),
                    'received' => __('panel.resources.warehouse.statuses.received'),
                ])
                ->live()
                ->required(),
            DatePicker::make('required_on')
                ->label(__('panel.resources.warehouse.fields.required_on'))
                ->required(),
            TextInput::make('responsible_name')
                ->label(__('panel.resources.warehouse.fields.responsible_name'))
                ->maxLength(255),
            Select::make('approved_by')
                ->label(__('panel.resources.warehouse.fields.approved_by'))
                ->options(User::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable(),
            DateTimePicker::make('approved_at')
                ->label(__('panel.resources.warehouse.fields.approved_at')),
            DateTimePicker::make('received_at')
                ->label(__('panel.resources.warehouse.fields.received_at')),
            Textarea::make('notes')
                ->label(__('panel.resources.warehouse.fields.notes'))
                ->columnSpanFull(),
            Textarea::make('evidence_notes')
                ->label(__('panel.resources.warehouse.fields.evidence_notes'))
                ->required(fn ($get): bool => in_array($get('status'), ['dispatched', 'received'], true))
                ->columnSpanFull(),
        ]);
    }
}
