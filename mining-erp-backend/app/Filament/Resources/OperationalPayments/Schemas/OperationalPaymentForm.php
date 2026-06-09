<?php

namespace App\Filament\Resources\OperationalPayments\Schemas;

use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftFront;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OperationalPaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('shift_id')
                ->label(__('panel.resources.payments.fields.shift'))
                ->options(Shift::query()->orderByDesc('id')->pluck('shift_code', 'id')->all())
                ->searchable()
                ->live()
                ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                    if (blank($state)) {
                        return;
                    }

                    $shift = Shift::query()->with('productions')->find($state);

                    if (! $shift) {
                        return;
                    }

                    $productionTotal = round((float) $shift->productions->sum('quantity'), 2);

                    $set('front_id', $shift->front_id);
                    $set('source_reference', $get('source_reference') ?: "Turno {$shift->shift_code}");
                    $set('concept', $get('concept') ?: __('panel.resources.payments.defaults.shift_concept'));
                    $set('calculated_on', $get('calculated_on') ?: now()->toDateString());

                    if ((float) ($get('base_amount') ?? 0) === 0.0 && $productionTotal > 0) {
                        $set('base_amount', $productionTotal);
                        $set('final_amount', round($productionTotal + (float) ($get('adjustment_amount') ?? 0), 2));
                    }
                }),
            Select::make('front_id')
                ->label(__('panel.resources.payments.fields.front_id'))
                ->options(ShiftFront::query()->orderBy('label')->pluck('label', 'code')->all())
                ->searchable()
                ->native(false),
            TextInput::make('employee_name')->label(__('panel.resources.payments.fields.employee_name'))->required(),
            TextInput::make('concept')->label(__('panel.resources.payments.fields.concept'))->required(),
            TextInput::make('base_amount')->label(__('panel.resources.payments.fields.base_amount'))->numeric()->required(),
            TextInput::make('adjustment_amount')
                ->label(__('panel.resources.payments.fields.adjustment_amount'))
                ->numeric()
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, Get $get, Set $set) => $set('final_amount', round((float) ($get('base_amount') ?? 0) + (float) $state, 2))),
            TextInput::make('final_amount')
                ->label(__('panel.resources.payments.fields.final_amount'))
                ->numeric()
                ->readOnly()
                ->required(),
            Select::make('status')
                ->label(__('panel.resources.payments.fields.status'))
                ->options([
                    'draft' => __('panel.resources.payments.statuses.draft'),
                    'approved' => __('panel.resources.payments.statuses.approved'),
                    'rejected' => __('panel.resources.payments.statuses.rejected'),
                ])
                ->required(),
            DatePicker::make('calculated_on')
                ->label(__('panel.resources.payments.fields.calculated_on')),
            Select::make('approved_by')
                ->label(__('panel.resources.payments.fields.approved_by'))
                ->options(User::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable(),
            DateTimePicker::make('approved_at')->label(__('panel.resources.payments.fields.approved_at')),
            Textarea::make('source_reference')->label(__('panel.resources.payments.fields.source_reference'))->columnSpanFull(),
            Textarea::make('adjustment_notes')->label(__('panel.resources.payments.fields.adjustment_notes'))->columnSpanFull(),
        ]);
    }
}
