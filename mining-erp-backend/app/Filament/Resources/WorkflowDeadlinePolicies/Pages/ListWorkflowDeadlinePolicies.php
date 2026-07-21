<?php

namespace App\Filament\Resources\WorkflowDeadlinePolicies\Pages;

use App\Filament\Resources\WorkflowDeadlinePolicies\WorkflowDeadlinePolicyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWorkflowDeadlinePolicies extends ListRecords
{
    protected static string $resource = WorkflowDeadlinePolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
