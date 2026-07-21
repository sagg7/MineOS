<?php

namespace App\Filament\Resources\TopographyConciliations\Pages;

use App\Filament\Resources\TopographyConciliations\TopographyConciliationResource;
use App\Modules\Topography\Models\TopographyConciliation;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTopographyConciliation extends EditRecord
{
    protected static string $resource = TopographyConciliationResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var TopographyConciliation $record */
        $record = $this->record;

        $data['shift_ids'] = $record->shifts()->pluck('shifts.id')->all();
        $data['measured_at'] = $record->measured_at?->format('Y-m-d H:i:s')
            ?? $record->measured_on?->startOfDay()->format('Y-m-d H:i:s');

        if ($data['shift_ids'] === [] && $record->shift_id !== null) {
            $data['shift_ids'] = [$record->shift_id];
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $shiftIds = TopographyConciliation::normalizeShiftIds($data['shift_ids'] ?? []);

        $data['shift_id'] = $shiftIds[0] ?? null;
        $data['reported_volume'] = TopographyConciliation::calculateReportedVolumeForShifts($shiftIds);
        unset($data['shift_ids']);

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var TopographyConciliation $record */
        $record = $this->record;
        $record->syncRelatedShifts($this->data['shift_ids'] ?? []);
    }
}
