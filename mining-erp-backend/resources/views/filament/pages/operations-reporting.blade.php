<x-filament-panels::page>
    @php($report = $this->getReport())

    <div class="mineos-page">
        <section class="mineos-hero">
            <div>
                <div class="mineos-kicker">{{ __('panel.reporting.kicker') }}</div>
                <h2 class="mineos-title">{{ __('panel.reporting.title') }}</h2>
                <p class="mineos-copy">{{ __('panel.reporting.description') }}</p>
            </div>
            <div class="mineos-meta">
                <div class="mineos-meta-chip"><strong>{{ $report['metrics']['shifts'] }}</strong> {{ __('panel.reporting.meta_total_shifts') }}</div>
                <div class="mineos-meta-chip"><strong>{{ $report['metrics']['closure_rate'] }}%</strong> {{ __('panel.reporting.meta_closure_rate') }}</div>
                <div class="mineos-meta-chip"><strong>{{ $report['metrics']['approved'] }}</strong> {{ __('panel.reporting.meta_approved') }}</div>
            </div>
        </section>

        <section class="mineos-filter-panel">
            <div class="mineos-section-header">
                <div>
                    <div class="mineos-section-kicker">{{ __('panel.reporting.filters.kicker') }}</div>
                    <h3 class="mineos-section-title">{{ __('panel.reporting.filters.title') }}</h3>
                    <p class="mineos-section-copy">{{ __('panel.reporting.filters.copy') }}</p>
                </div>
            </div>

            <div class="mineos-filter-grid">
                <label class="mineos-field">
                    <span class="mineos-label">{{ __('panel.reporting.filters.status') }}</span>
                    <select wire:model.live="status" class="mineos-select">
                        <option value="">{{ __('panel.reporting.filters.all_statuses') }}</option>
                        <option value="open">{{ __('panel.reporting.filters.open') }}</option>
                        <option value="closed">{{ __('panel.reporting.filters.closed') }}</option>
                    </select>
                </label>
                <label class="mineos-field">
                    <span class="mineos-label">{{ __('panel.reporting.filters.front') }}</span>
                    <select wire:model.live="frontId" class="mineos-select">
                        <option value="">{{ __('panel.common.all') }}</option>
                        @foreach ($this->getAvailableFronts() as $front)
                            <option value="{{ $front }}">{{ $front }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="mineos-field">
                    <span class="mineos-label">{{ __('panel.reporting.filters.from') }}</span>
                    <input wire:model.live="dateFrom" type="date" class="mineos-input" />
                </label>
                <label class="mineos-field">
                    <span class="mineos-label">{{ __('panel.reporting.filters.to') }}</span>
                    <input wire:model.live="dateTo" type="date" class="mineos-input" />
                </label>
                <label class="mineos-check-card">
                    <input wire:model.live="onlyEvidenceGaps" type="checkbox" />
                    <span>{{ __('panel.reporting.filters.evidence_gaps_only') }}</span>
                </label>
            </div>

            <div class="mineos-filter-actions">
                <a href="{{ $this->exportUrl('csv') }}" class="mineos-btn">{{ __('panel.common.export_csv') }}</a>
                <a href="{{ $this->exportUrl('pdf') }}" class="mineos-btn mineos-btn-secondary">{{ __('panel.common.export_pdf') }}</a>
            </div>
        </section>

        <section class="mineos-metrics">
            <article class="mineos-metric mineos-metric-info">
                <div class="mineos-metric-label">{{ __('panel.reporting.metrics.shifts.label') }}</div>
                <div class="mineos-metric-value">{{ $report['metrics']['shifts'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.reporting.metrics.shifts.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-info">
                <div class="mineos-metric-label">{{ __('panel.reporting.metrics.segments.label') }}</div>
                <div class="mineos-metric-value">{{ $report['metrics']['segments'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.reporting.metrics.segments.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-success">
                <div class="mineos-metric-label">{{ __('panel.reporting.metrics.closure_rate.label') }}</div>
                <div class="mineos-metric-value">{{ $report['metrics']['closure_rate'] }}%</div>
                <div class="mineos-metric-copy">{{ __('panel.reporting.metrics.closure_rate.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-warning">
                <div class="mineos-metric-label">{{ __('panel.reporting.metrics.evidence_gap.label') }}</div>
                <div class="mineos-metric-value">{{ $report['metrics']['evidence_gap'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.reporting.metrics.evidence_gap.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-danger">
                <div class="mineos-metric-label">{{ __('panel.reporting.metrics.approved.label') }}</div>
                <div class="mineos-metric-value">{{ $report['metrics']['approved'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.reporting.metrics.approved.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-warning">
                <div class="mineos-metric-label">{{ __('panel.reporting.metrics.blasting_reports.label') }}</div>
                <div class="mineos-metric-value">{{ $report['metrics']['blasting_reports'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.reporting.metrics.blasting_reports.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-info">
                <div class="mineos-metric-label">{{ __('panel.reporting.metrics.haulage_records.label') }}</div>
                <div class="mineos-metric-value">{{ $report['metrics']['haulage_records'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.reporting.metrics.haulage_records.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-success">
                <div class="mineos-metric-label">{{ __('panel.reporting.metrics.topography_links.label') }}</div>
                <div class="mineos-metric-value">{{ $report['metrics']['topography_links'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.reporting.metrics.topography_links.copy') }}</div>
            </article>
        </section>

        <section class="mineos-grid-2">
            <article class="mineos-surface">
                <div class="mineos-section">
                    <div class="mineos-section-header">
                        <div>
                            <h3 class="mineos-section-title">{{ __('panel.reporting.front_summary.title') }}</h3>
                            <p class="mineos-section-copy">{{ __('panel.reporting.front_summary.copy') }}</p>
                        </div>
                    </div>
                    <div class="mineos-table-wrap">
                        <table class="mineos-table">
                            <thead>
                                <tr>
                                    <th>{{ __('panel.reporting.front_summary.front') }}</th>
                                    <th>{{ __('panel.reporting.front_summary.shifts') }}</th>
                                    <th>{{ __('panel.reporting.front_summary.segments') }}</th>
                                    <th>{{ __('panel.reporting.front_summary.closed') }}</th>
                                    <th>{{ __('panel.reporting.front_summary.blasting') }}</th>
                                    <th>{{ __('panel.reporting.front_summary.haulage') }}</th>
                                    <th>{{ __('panel.reporting.front_summary.gap') }}</th>
                                    <th>{{ __('panel.reporting.front_summary.approved') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report['frontSummary'] as $row)
                                    <tr>
                                        <td><div class="mineos-row-title">{{ $row['front_id'] }}</div></td>
                                        <td>{{ $row['shifts'] }}</td>
                                        <td>{{ $row['segments'] }}</td>
                                        <td>{{ $row['closed'] }}</td>
                                        <td>{{ $row['blasting_reports'] }}</td>
                                        <td>{{ $row['haulage_records'] }}</td>
                                        <td>{{ $row['evidence_gap'] }}</td>
                                        <td>{{ $row['approved'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </article>

            <article class="mineos-surface">
                <div class="mineos-section">
                    <div class="mineos-section-header">
                        <div>
                            <h3 class="mineos-section-title">{{ __('panel.reporting.trend.title') }}</h3>
                            <p class="mineos-section-copy">{{ __('panel.reporting.trend.copy') }}</p>
                        </div>
                    </div>
                    <div class="mineos-table-wrap">
                        <table class="mineos-table">
                            <thead>
                                <tr>
                                    <th>{{ __('panel.reporting.trend.day') }}</th>
                                    <th>{{ __('panel.reporting.trend.shifts') }}</th>
                                    <th>{{ __('panel.reporting.trend.segments') }}</th>
                                    <th>{{ __('panel.reporting.trend.closures') }}</th>
                                    <th>{{ __('panel.reporting.trend.blasting') }}</th>
                                    <th>{{ __('panel.reporting.trend.haulage') }}</th>
                                    <th>{{ __('panel.reporting.trend.production') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report['trend'] as $row)
                                    <tr>
                                        <td><div class="mineos-row-title">{{ $row['day'] }}</div></td>
                                        <td>{{ $row['shifts'] }}</td>
                                        <td>{{ $row['segments'] }}</td>
                                        <td>{{ $row['closures'] }}</td>
                                        <td>{{ $row['blasting_reports'] }}</td>
                                        <td>{{ $row['haulage_records'] }}</td>
                                        <td>{{ $row['productions'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </article>
        </section>
    </div>
</x-filament-panels::page>
