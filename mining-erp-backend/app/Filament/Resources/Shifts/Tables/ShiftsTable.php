<?php

namespace App\Filament\Resources\Shifts\Tables;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Support\ShiftConsoleState;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShiftsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with('validation.reviewer')
                ->withCount(['incidents', 'evidences', 'productions'])
                ->latest('id'))
            ->columns([
                TextColumn::make('shift_code')
                    ->label(__('panel.resources.shifts.fields.shift_code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('front_id')
                    ->label(__('panel.resources.shifts.fields.front_id'))
                    ->badge()
                    ->searchable(),
                TextColumn::make('crew_name')
                    ->label(__('panel.resources.shifts.fields.crew_name'))
                    ->searchable(),
                TextColumn::make('supervisor_name')
                    ->label(__('panel.resources.shifts.fields.supervisor_name'))
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('panel.resources.shifts.fields.status'))
                    ->formatStateUsing(fn (string $state): string => __('panel.common.' . $state))
                    ->badge()
                    ->color(fn (string $state): string => $state === 'closed' ? 'success' : 'warning'),
                TextColumn::make('validation_state')
                    ->label(__('panel.resources.shifts.fields.validation_state'))
                    ->state(fn (Shift $record): string => ShiftConsoleState::validationStateForShift($record))
                    ->formatStateUsing(fn (string $state): string => __('panel.validation.states.' . $state))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ready' => 'success',
                        'attention' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('productions_count')
                    ->label(__('panel.resources.shifts.fields.productions_count'))
                    ->numeric(),
                TextColumn::make('incidents_count')
                    ->label(__('panel.resources.shifts.fields.incidents_count'))
                    ->numeric(),
                TextColumn::make('evidences_count')
                    ->label(__('panel.resources.shifts.fields.evidences_count'))
                    ->numeric(),
                TextColumn::make('closed_at')
                    ->label(__('panel.resources.shifts.fields.closed_at'))
                    ->dateTime()
                    ->placeholder(__('panel.common.open'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('panel.resources.shifts.fields.status'))
                    ->options([
                        'open' => __('panel.common.open'),
                        'closed' => __('panel.common.closed'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
