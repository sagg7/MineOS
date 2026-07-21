<?php

namespace App\Filament\Resources\TopographyConciliations\Pages;

use App\Filament\Resources\TopographyConciliations\TopographyConciliationResource;
use App\Modules\Topography\Models\TopographyConciliation;
use Filament\Resources\Pages\CreateRecord;

class CreateTopographyConciliation extends CreateRecord
{
    protected static string $resource = TopographyConciliationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $shiftIds = TopographyConciliation::normalizeShiftIds($data['shift_ids'] ?? []);

        $data['shift_id'] = $shiftIds[0] ?? null;
        $data['reported_volume'] = TopographyConciliation::calculateReportedVolumeForShifts($shiftIds);
        $data['created_by'] = auth()->id();
        unset($data['shift_ids']);

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var TopographyConciliation $record */
        $record = $this->record;
        $record->syncRelatedShifts($this->data['shift_ids'] ?? []);
    }
}
