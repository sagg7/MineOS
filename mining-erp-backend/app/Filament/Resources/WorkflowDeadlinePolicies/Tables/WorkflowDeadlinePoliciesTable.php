<?php

namespace App\Filament\Resources\WorkflowDeadlinePolicies\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WorkflowDeadlinePoliciesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('policy_key')->label(__('panel.resources.workflow_deadline_policies.fields.policy_key'))->searchable(),
                TextColumn::make('label')->label(__('panel.resources.workflow_deadline_policies.fields.label'))->searchable(),
                IconColumn::make('is_active')->label(__('panel.resources.workflow_deadline_policies.fields.is_active'))->boolean(),
                TextColumn::make('channel')->label(__('panel.resources.workflow_deadline_policies.fields.channel')),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
