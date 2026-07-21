<?php

namespace App\Filament\Resources\PayrollAcknowledgements\Schemas;

use App\Modules\Payments\Models\PayrollRunLine;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PayrollAcknowledgementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('payroll_run_line_id')
                ->label(__('panel.resources.payroll_acknowledgements.fields.line'))
                ->options(
                    PayrollRunLine::query()
                        ->with('run')
                        ->orderByDesc('id')
                        ->get()
                        ->mapWithKeys(fn (PayrollRunLine $line): array => [
                            $line->id => "#{$line->payroll_run_id} | {$line->employee_name}",
                        ])
                        ->all(),
                )
                ->searchable()
                ->required(),
            Select::make('status')
                ->label(__('panel.resources.payroll_acknowledgements.fields.state'))
                ->options([
                    'pending' => __('panel.common.pending'),
                    'signed' => __('panel.common.active'),
                ])
                ->required(),
            TextInput::make('delivery_channel')
                ->label(__('panel.resources.payroll_acknowledgements.fields.delivery_channel'))
                ->required()
                ->maxLength(80),
            TextInput::make('delivery_target')
                ->label(__('panel.resources.payroll_acknowledgements.fields.delivery_target'))
                ->maxLength(255),
            TextInput::make('signature_token')
                ->label(__('panel.resources.payroll_acknowledgements.fields.signature_token'))
                ->required()
                ->maxLength(80),
            DateTimePicker::make('delivered_at')
                ->label(__('panel.resources.payroll_acknowledgements.fields.delivered_at')),
            DateTimePicker::make('signed_at')
                ->label(__('panel.resources.payroll_acknowledgements.fields.signed_at')),
            TextInput::make('reminder_count')
                ->label(__('panel.resources.payroll_acknowledgements.fields.reminder_count'))
                ->numeric()
                ->default(0),
        ]);
    }
}
