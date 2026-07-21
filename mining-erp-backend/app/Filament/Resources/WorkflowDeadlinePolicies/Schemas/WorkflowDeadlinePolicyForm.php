<?php

namespace App\Filament\Resources\WorkflowDeadlinePolicies\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class WorkflowDeadlinePolicyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('policy_key')->label(__('panel.resources.workflow_deadline_policies.fields.policy_key'))->required()->maxLength(80),
            TextInput::make('label')->label(__('panel.resources.workflow_deadline_policies.fields.label'))->required(),
            Toggle::make('is_active')->label(__('panel.resources.workflow_deadline_policies.fields.is_active')),
            TextInput::make('hour_threshold')->label(__('panel.resources.workflow_deadline_policies.fields.hour_threshold'))->numeric(),
            TextInput::make('reminder_after_hours')->label(__('panel.resources.workflow_deadline_policies.fields.reminder_after_hours'))->numeric(),
            TextInput::make('channel')->label(__('panel.resources.workflow_deadline_policies.fields.channel'))->required()->maxLength(40),
            KeyValue::make('settings')->label(__('panel.resources.workflow_deadline_policies.fields.settings')),
        ]);
    }
}
