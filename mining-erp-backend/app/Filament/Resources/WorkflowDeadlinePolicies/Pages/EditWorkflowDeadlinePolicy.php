<?php

namespace App\Filament\Resources\WorkflowDeadlinePolicies\Pages;

use App\Filament\Resources\WorkflowDeadlinePolicies\WorkflowDeadlinePolicyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWorkflowDeadlinePolicy extends EditRecord
{
    protected static string $resource = WorkflowDeadlinePolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
