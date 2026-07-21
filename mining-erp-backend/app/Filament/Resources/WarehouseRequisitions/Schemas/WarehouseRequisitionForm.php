<?php

namespace App\Filament\Resources\WarehouseRequisitions\Schemas;

use App\Modules\Operations\Models\ShiftFront;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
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
                ->disabled()
                ->dehydrated(false)
                ->placeholder('REQ-YYYYMMDD-0001'),
            Select::make('front_id')
                ->label(__('panel.resources.warehouse.fields.front_id'))
                ->options(ShiftFront::query()->where('is_active', true)->orderBy('label')->pluck('label', 'code')->all())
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
                ->minValue(0.01)
                ->required(),
            TextInput::make('unit')
                ->label(__('panel.resources.warehouse.fields.unit'))
                ->required()
                ->maxLength(20),
            Hidden::make('status')->default('draft'),
            DatePicker::make('required_on')
                ->label(__('panel.resources.warehouse.fields.required_on'))
                ->required(),
            TextInput::make('responsible_name')
                ->label(__('panel.resources.warehouse.fields.responsible_name'))
                ->default(fn (): ?string => auth()->user()?->name)
                ->readOnly()
                ->maxLength(255),
            Textarea::make('notes')
                ->label(__('panel.resources.warehouse.fields.notes'))
                ->columnSpanFull(),
            Textarea::make('evidence_notes')
                ->label(__('panel.resources.warehouse.fields.evidence_notes'))
                ->columnSpanFull(),
        ]);
    }
}