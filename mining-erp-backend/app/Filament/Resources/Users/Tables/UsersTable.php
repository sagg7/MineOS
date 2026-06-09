<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('roles')->latest('id'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('panel.resources.users.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('panel.resources.users.fields.email'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('panel.resources.users.fields.is_active'))
                    ->boolean(),
                TextColumn::make('roles')
                    ->label(__('panel.resources.users.fields.roles'))
                    ->state(fn (User $record): string => $record->roles->pluck('label')->join(', ') ?: __('panel.common.none'))
                    ->wrap(),
                TextColumn::make('preferred_locale')
                    ->label(__('panel.resources.users.fields.preferred_locale'))
                    ->badge(),
                TextColumn::make('preferred_theme')
                    ->label(__('panel.resources.users.fields.preferred_theme'))
                    ->badge(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
