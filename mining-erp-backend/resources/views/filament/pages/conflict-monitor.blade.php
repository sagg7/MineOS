<x-filament-panels::page>
    @php($metrics = $this->getMetrics())

    <div class="mineos-page">
        <section class="mineos-hero">
            <div>
                <div class="mineos-kicker">{{ __('panel.conflicts.kicker') }}</div>
                <h2 class="mineos-title">{{ __('panel.conflicts.title') }}</h2>
                <p class="mineos-copy">{{ __('panel.conflicts.description') }}</p>
            </div>
            <div class="mineos-meta">
                <div class="mineos-meta-chip"><strong>{{ $metrics['recent_conflicts'] }}</strong> {{ __('panel.conflicts.meta_recent') }}</div>
                <div class="mineos-meta-chip"><strong>{{ $metrics['validation_conflicts'] }}</strong> {{ __('panel.conflicts.meta_validation') }}</div>
                <div class="mineos-meta-chip"><strong>{{ $metrics['affected_shifts'] }}</strong> {{ __('panel.conflicts.meta_affected') }}</div>
            </div>
        </section>

        <section class="mineos-metrics">
            <article class="mineos-metric mineos-metric-danger">
                <div class="mineos-metric-label">{{ __('panel.conflicts.metrics.recent_conflicts.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['recent_conflicts'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.conflicts.metrics.recent_conflicts.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-warning">
                <div class="mineos-metric-label">{{ __('panel.conflicts.metrics.production_conflicts.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['production_conflicts'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.conflicts.metrics.production_conflicts.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-info">
                <div class="mineos-metric-label">{{ __('panel.conflicts.metrics.validation_conflicts.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['validation_conflicts'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.conflicts.metrics.validation_conflicts.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-success">
                <div class="mineos-metric-label">{{ __('panel.conflicts.metrics.affected_shifts.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['affected_shifts'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.conflicts.metrics.affected_shifts.copy') }}</div>
            </article>
        </section>

        <section class="mineos-surface">
            <div class="mineos-section">
                <div class="mineos-section-header">
                    <div>
                        <h3 class="mineos-section-title">{{ __('panel.conflicts.table.title') }}</h3>
                        <p class="mineos-section-copy">{{ __('panel.common.source') }} <span class="mineos-inline-code">operational_events</span></p>
                    </div>
                </div>

                @if (empty($this->getEntries()))
                    <div class="mineos-empty">{{ __('panel.conflicts.table.empty') }}</div>
                @else
                    <div class="mineos-table-wrap">
                        <table class="mineos-table">
                            <thead>
                                <tr>
                                    <th>{{ __('panel.conflicts.table.timestamp') }}</th>
                                    <th>{{ __('panel.conflicts.table.shift') }}</th>
                                    <th>{{ __('panel.conflicts.table.operation') }}</th>
                                    <th>{{ __('panel.conflicts.table.client_revision') }}</th>
                                    <th>{{ __('panel.conflicts.table.current_revision') }}</th>
                                    <th>{{ __('panel.conflicts.table.message') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->getEntries() as $entry)
                                    <tr>
                                        <td>{{ $entry['timestamp'] }}</td>
                                        <td><div class="mineos-row-title">{{ $entry['shift_code'] }}</div></td>
                                        <td>{{ __('panel.conflicts.operation_types.' . $entry['operation_type']) }}</td>
                                        <td>{{ $entry['client_revision'] ?? __('panel.common.na') }}</td>
                                        <td>{{ $entry['current_revision'] ?? __('panel.common.na') }}</td>
                                        <td>{{ $entry['message'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </div>
</x-filament-panels::page>
