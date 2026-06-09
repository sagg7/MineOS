<?php

namespace App\Filament\Pages;

use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Support\OperationsReportingAggregator;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class OperationsReporting extends Page
{
    protected string $view = 'filament.pages.operations-reporting';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedPresentationChartBar;

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'reporting/operations';

    public ?string $status = null;

    public ?string $frontId = null;

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public bool $onlyEvidenceGaps = false;

    public function mount(): void
    {
        $this->status = request()->string('status')->toString() ?: null;
        $this->frontId = request()->string('front_id')->toString() ?: null;
        $this->dateFrom = request()->string('date_from')->toString() ?: null;
        $this->dateTo = request()->string('date_to')->toString() ?: null;
        $this->onlyEvidenceGaps = request()->boolean('only_evidence_gaps');
    }

    public function getReport(): array
    {
        return app(OperationsReportingAggregator::class)->build([
            'status' => $this->status ?: null,
            'front_id' => $this->frontId ?: null,
            'date_from' => $this->dateFrom ?: null,
            'date_to' => $this->dateTo ?: null,
            'only_evidence_gaps' => $this->onlyEvidenceGaps,
        ]);
    }

    public function getAvailableFronts(): array
    {
        return Shift::query()
            ->distinct()
            ->orderBy('front_id')
            ->pluck('front_id')
            ->filter()
            ->values()
            ->all();
    }

    public function exportUrl(string $format): string
    {
        return route('reporting.executive.index', array_filter([
            'status' => $this->status,
            'front_id' => $this->frontId,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'only_evidence_gaps' => $this->onlyEvidenceGaps ? '1' : null,
            'export' => $format,
        ]));
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('reporting.operations.view')
            || auth()->user()?->hasPermission('shift.capture.view')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.reporting.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.reporting');
    }

    public function getTitle(): string|Htmlable
    {
        return __('panel.reporting.title');
    }
}
