<?php

namespace App\Filament\Pages;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Support\ShiftConsoleState;
use App\Shared\Application\ReviewShiftValidation;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class ValidationBoard extends Page
{
    protected string $view = 'filament.pages.validation-board';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'operations/validation';

    public string $selectedState = 'all';

    public function mount(): void
    {
        $selectedState = request()->string('state')->toString();

        if (in_array($selectedState, ['ready', 'attention', 'in_progress', 'all'], true)) {
            $this->selectedState = $selectedState;
        }
    }

    public function getRows(): Collection
    {
        $rows = Shift::query()
            ->with('validation.reviewer')
            ->withCount(['incidents', 'evidences', 'productions'])
            ->latest('id')
            ->get()
            ->map(function (Shift $shift): array {
                $state = ShiftConsoleState::validationStateForShift($shift);

                return [
                    'id' => $shift->id,
                    'shift_code' => $shift->shift_code,
                    'front_id' => $shift->front_id,
                    'crew_name' => $shift->crew_name,
                    'supervisor_name' => $shift->supervisor_name,
                    'status' => $shift->status,
                    'incidents_count' => $shift->incidents_count,
                    'evidences_count' => $shift->evidences_count,
                    'productions_count' => $shift->productions_count,
                    'validation_state' => $state,
                    'variance_note' => ShiftConsoleState::varianceNote(
                        productionsCount: $shift->productions_count,
                        incidentsCount: $shift->incidents_count,
                        evidencesCount: $shift->evidences_count,
                    ),
                    'review_decision' => $shift->validation?->decision ?? 'pending',
                    'review_notes' => $shift->validation?->notes,
                    'reviewed_by_name' => $shift->validation?->reviewer?->name,
                    'reviewed_at' => $shift->validation?->reviewed_at?->format('Y-m-d H:i'),
                ];
            });

        if ($this->selectedState === 'all') {
            return $rows;
        }

        return $rows->where('validation_state', $this->selectedState)->values();
    }

    public function getMetrics(): array
    {
        $rows = $this->getRows();

        return [
            'ready' => $rows->where('validation_state', 'ready')->count(),
            'attention' => $rows->where('validation_state', 'attention')->count(),
            'in_progress' => $rows->where('validation_state', 'in_progress')->count(),
            'approved' => $rows->where('review_decision', 'approved')->count(),
        ];
    }

    public function reviewShift(int $shiftId, string $decision): void
    {
        abort_unless(auth()->user()?->hasPermission('shift.validation.review'), 403);

        try {
            $shift = Shift::query()->findOrFail($shiftId);

            app(ReviewShiftValidation::class)->handle(
                shift: $shift,
                decision: $decision,
                notes: null,
                reviewer: auth()->user(),
            );

            Notification::make()
                ->title(__('panel.validation.notifications.success', [
                    'shift' => $shift->shift_code,
                    'decision' => __('panel.validation.decisions.' . $decision),
                ]))
                ->success()
                ->send();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title(__('panel.validation.notifications.error_title'))
                ->body(collect($exception->errors())->flatten()->join(' '))
                ->danger()
                ->send();
        }
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.validation.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public function getTitle(): string|Htmlable
    {
        return __('panel.validation.title');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('operations.validation.view')
            || auth()->user()?->hasPermission('shift.validation.review')
            || false;
    }
}
