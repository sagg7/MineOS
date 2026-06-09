<x-filament-panels::page>
    @php($metrics = $this->getMetrics())

    <div class="mineos-page">
        <section class="mineos-hero">
            <div>
                <div class="mineos-kicker">{{ __('panel.audit.kicker') }}</div>
                <h2 class="mineos-title">{{ __('panel.audit.title') }}</h2>
                <p class="mineos-copy">{{ __('panel.audit.description') }}</p>
            </div>
            <div class="mineos-meta">
                <div class="mineos-meta-chip"><strong>{{ $metrics['filtered_entries'] }}</strong> {{ __('panel.audit.meta_entries') }}</div>
                <div class="mineos-meta-chip"><strong>{{ $metrics['distinct_events'] }}</strong> {{ __('panel.audit.meta_events') }}</div>
                <div class="mineos-meta-chip"><strong>{{ $metrics['warnings'] }}</strong> {{ __('panel.audit.meta_warnings') }}</div>
            </div>
        </section>

        <section class="mineos-surface mineos-section">
            <div class="mineos-section-header">
                <div>
                    <h3 class="mineos-section-title">{{ __('panel.audit.filters.title') }}</h3>
                    <p class="mineos-section-copy">{{ __('panel.audit.filters.copy') }}</p>
                </div>
            </div>

            <div class="mineos-filter-grid">
                <label class="mineos-field">
                    <span class="mineos-label">{{ __('panel.audit.filters.module') }}</span>
                    <select wire:model.live="module" class="mineos-select">
                        <option value="">{{ __('panel.audit.filters.all_modules') }}</option>
                        @foreach ($this->getAvailableModules() as $module)
                            <option value="{{ $module }}">{{ $module }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="mineos-field">
                    <span class="mineos-label">{{ __('panel.audit.filters.event') }}</span>
                    <select wire:model.live="event" class="mineos-select">
                        <option value="">{{ __('panel.audit.filters.all_events') }}</option>
                        @foreach ($this->getAvailableEvents() as $event)
                            <option value="{{ $event }}">{{ $event }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="mineos-field mineos-field-span-2">
                    <span class="mineos-label">{{ __('panel.audit.filters.actor') }}</span>
                    <input
                        wire:model.live.debounce.300ms="actor"
                        type="text"
                        class="mineos-input"
                        placeholder="{{ __('panel.audit.filters.actor_placeholder') }}"
                    />
                </label>

                <div class="mineos-grid-2">
                    <label class="mineos-field">
                        <span class="mineos-label">{{ __('panel.audit.filters.from') }}</span>
                        <input wire:model.live="dateFrom" type="date" class="mineos-input" />
                    </label>
                    <label class="mineos-field">
                        <span class="mineos-label">{{ __('panel.audit.filters.to') }}</span>
                        <input wire:model.live="dateTo" type="date" class="mineos-input" />
                    </label>
                </div>
            </div>
        </section>

        <section class="mineos-metrics">
            <article class="mineos-metric mineos-metric-warning">
                <div class="mineos-metric-label">{{ __('panel.audit.metrics.filtered_entries.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['filtered_entries'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.audit.metrics.filtered_entries.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-info">
                <div class="mineos-metric-label">{{ __('panel.audit.metrics.distinct_events.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['distinct_events'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.audit.metrics.distinct_events.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-success">
                <div class="mineos-metric-label">{{ __('panel.audit.metrics.actors.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['actors'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.audit.metrics.actors.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-danger">
                <div class="mineos-metric-label">{{ __('panel.audit.metrics.warnings.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['warnings'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.audit.metrics.warnings.copy') }}</div>
            </article>
        </section>

        <section class="mineos-surface">
            <div class="mineos-section">
                <div class="mineos-section-header">
                    <div>
                        <h3 class="mineos-section-title">{{ __('panel.audit.table.title') }}</h3>
                        <p class="mineos-section-copy">{{ __('panel.audit.table.copy') }}</p>
                    </div>
                </div>

                @if (empty($this->getEntries()))
                    <div class="mineos-empty">{{ __('panel.audit.table.empty') }}</div>
                @else
                    <div class="mineos-table-wrap">
                        <table class="mineos-table">
                            <thead>
                                <tr>
                                    <th>{{ __('panel.audit.table.timestamp') }}</th>
                                    <th>{{ __('panel.audit.table.severity') }}</th>
                                    <th>{{ __('panel.audit.table.module') }}</th>
                                    <th>{{ __('panel.audit.table.event') }}</th>
                                    <th>{{ __('panel.audit.table.actor') }}</th>
                                    <th>{{ __('panel.audit.table.message_context') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->getEntries() as $entry)
                                    <tr>
                                        <td>
                                            <div class="mineos-row-title">{{ $entry['timestamp'] }}</div>
                                        </td>
                                        <td>
                                            <span class="mineos-badge
                                                @if (in_array($entry['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true)) mineos-badge-danger
                                                @elseif ($entry['level'] === 'WARNING') mineos-badge-warning
                                                @else mineos-badge-info @endif">
                                                {{ $entry['level'] }}
                                            </span>
                                        </td>
                                        <td><span class="mineos-inline-code">{{ $entry['module'] }}</span></td>
                                        <td>
                                            <div class="mineos-row-title">{{ $entry['event'] }}</div>
                                        </td>
                                        <td>{{ $entry['actor'] ?? __('panel.common.na') }}</td>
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
