<x-filament-panels::page>
    @php($metrics = $this->getMetrics())

    <div class="mineos-page">
        <section class="mineos-hero">
            <div>
                <div class="mineos-kicker">{{ __('panel.logs.kicker') }}</div>
                <h2 class="mineos-title">{{ __('panel.logs.title') }}</h2>
                <p class="mineos-copy">{{ __('panel.logs.description') }}</p>
            </div>
            <div class="mineos-meta">
                <div class="mineos-meta-chip"><strong>{{ $metrics['parsed_entries'] }}</strong> {{ __('panel.logs.meta_parsed_rows') }}</div>
                <div class="mineos-meta-chip"><strong>{{ $metrics['operations_events'] }}</strong> {{ __('panel.logs.meta_operations_events') }}</div>
                <div class="mineos-meta-chip"><strong>{{ $metrics['critical_rows'] }}</strong> {{ __('panel.logs.meta_critical_rows') }}</div>
            </div>
        </section>

        <section class="mineos-metrics">
            <article class="mineos-metric mineos-metric-info">
                <div class="mineos-metric-label">{{ __('panel.logs.metrics.parsed_entries.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['parsed_entries'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.logs.metrics.parsed_entries.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-success">
                <div class="mineos-metric-label">{{ __('panel.logs.metrics.auth_events.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['auth_events'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.logs.metrics.auth_events.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-warning">
                <div class="mineos-metric-label">{{ __('panel.logs.metrics.operations_events.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['operations_events'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.logs.metrics.operations_events.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-danger">
                <div class="mineos-metric-label">{{ __('panel.logs.metrics.critical_rows.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['critical_rows'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.logs.metrics.critical_rows.copy') }}</div>
            </article>
        </section>

        <section class="mineos-surface">
            <div class="mineos-section">
                <div class="mineos-section-header">
                    <div>
                        <h3 class="mineos-section-title">{{ __('panel.logs.table.title') }}</h3>
                        <p class="mineos-section-copy">
                            {{ __('panel.logs.table.copy') }} <span class="mineos-inline-code">{{ $this->getLogPath() }}</span>
                        </p>
                    </div>
                </div>

                @if (empty($this->getEntries()))
                    <div class="mineos-empty">{{ __('panel.logs.table.empty') }}</div>
                @else
                    <div class="mineos-table-wrap">
                        <table class="mineos-table">
                            <thead>
                                <tr>
                                    <th>{{ __('panel.logs.table.timestamp') }}</th>
                                    <th>{{ __('panel.logs.table.level') }}</th>
                                    <th>{{ __('panel.logs.table.event') }}</th>
                                    <th>{{ __('panel.logs.table.message_context') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->getEntries() as $entry)
                                    <tr>
                                        <td>
                                            <div class="mineos-row-title">{{ $entry['timestamp'] }}</div>
                                            <div class="mineos-row-meta">{{ $entry['module'] }}</div>
                                        </td>
                                        <td>
                                            <span class="mineos-badge
                                                @if (in_array($entry['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true)) mineos-badge-danger
                                                @elseif ($entry['level'] === 'WARNING') mineos-badge-warning
                                                @else mineos-badge-info @endif">
                                                {{ $entry['level'] }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="mineos-row-title">{{ $entry['event'] }}</div>
                                        </td>
                                        <td>
                                            <div class="mineos-stack">
                                                <div>{{ $entry['message'] }}</div>
                                                @if (! empty($entry['context']))
                                                    <pre class="mineos-json">{{ json_encode($entry['context'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                                @endif
                                            </div>
                                        </td>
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
