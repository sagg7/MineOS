<?php

namespace App\Filament\Resources\BlastingReports\Schemas;

use App\Modules\Operations\Models\Shift;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BlastingReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('shift_id')
                    ->label(__('panel.resources.blasting_reports.fields.shift'))
                    ->options(Shift::query()->orderByDesc('id')->pluck('shift_code', 'id')->all())
                    ->searchable()
                    ->required(),
                TextInput::make('blast_hole_count')
                    ->label(__('panel.resources.blasting_reports.fields.blast_hole_count'))
                    ->numeric()
                    ->required(),
                TextInput::make('blast_hole_type')
                    ->label(__('panel.resources.blasting_reports.fields.blast_hole_type'))
                    ->required()
                    ->maxLength(120),
                TextInput::make('loaded_hole_count')
                    ->label(__('panel.resources.blasting_reports.fields.loaded_hole_count'))
                    ->numeric()
                    ->required(),
                Toggle::make('fired')
                    ->label(__('panel.resources.blasting_reports.fields.fired')),
                Textarea::make('notes')
                    ->label(__('panel.resources.blasting_reports.fields.notes'))
                    ->columnSpanFull(),
            ]);
    }
}
