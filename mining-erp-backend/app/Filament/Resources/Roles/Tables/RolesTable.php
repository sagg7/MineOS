<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Models\Role;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['users', 'permissions'])->latest('id'))
            ->columns([
                TextColumn::make('label')
                    ->label(__('panel.resources.roles.fields.label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('panel.resources.roles.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label(__('panel.resources.roles.fields.users_count'))
                    ->numeric(),
                TextColumn::make('permissions_count')
                    ->label(__('panel.resources.roles.fields.permissions_count'))
                    ->numeric(),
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
