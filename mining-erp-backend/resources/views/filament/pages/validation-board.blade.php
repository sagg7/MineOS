<x-filament-panels::page>
    @php($metrics = $this->getMetrics())

    <div class="mineos-page">
        <section class="mineos-hero">
            <div>
                <div class="mineos-kicker">{{ __('panel.validation.kicker') }}</div>
                <h2 class="mineos-title">{{ __('panel.validation.title') }}</h2>
                <p class="mineos-copy">
                    {{ __('panel.validation.description') }}
                </p>
            </div>
            <div class="mineos-meta">
                <div class="mineos-meta-chip"><strong>{{ $metrics['ready'] }}</strong> {{ __('panel.validation.meta_ready') }}</div>
                <div class="mineos-meta-chip"><strong>{{ $metrics['attention'] }}</strong> {{ __('panel.validation.meta_attention') }}</div>
                <div class="mineos-meta-chip"><strong>{{ $metrics['approved'] }}</strong> {{ __('panel.validation.meta_approved') }}</div>
            </div>
        </section>

        <section class="mineos-metrics">
            <article class="mineos-metric mineos-metric-success">
                <div class="mineos-metric-label">{{ __('panel.validation.metrics.ready.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['ready'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.validation.metrics.ready.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-danger">
                <div class="mineos-metric-label">{{ __('panel.validation.metrics.attention.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['attention'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.validation.metrics.attention.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-info">
                <div class="mineos-metric-label">{{ __('panel.validation.metrics.in_progress.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['in_progress'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.validation.metrics.in_progress.copy') }}</div>
            </article>
            <article class="mineos-metric mineos-metric-warning">
                <div class="mineos-metric-label">{{ __('panel.validation.metrics.approved.label') }}</div>
                <div class="mineos-metric-value">{{ $metrics['approved'] }}</div>
                <div class="mineos-metric-copy">{{ __('panel.validation.metrics.approved.copy') }}</div>
            </article>
        </section>

        <section class="mineos-filter-panel">
            <div class="mineos-section-header">
                <div>
                    <div class="mineos-section-kicker">{{ __('panel.validation.filter.kicker') }}</div>
                    <h3 class="mineos-section-title">{{ __('panel.validation.filter.title') }}</h3>
                    <p class="mineos-section-copy">{{ __('panel.validation.filter.copy') }}</p>
                </div>
            </div>

            <div class="mineos-filter-grid">
                <label class="mineos-field">
                    <span class="mineos-label">{{ __('panel.validation.filter.state') }}</span>
                    <select id="selected-state" wire:model.live="selectedState" class="mineos-select">
                        <option value="all">{{ __('panel.validation.filter.all_states') }}</option>
                        <option value="ready">{{ __('panel.validation.states.ready') }}</option>
                        <option value="attention">{{ __('panel.validation.states.attention') }}</option>
                        <option value="in_progress">{{ __('panel.validation.states.in_progress') }}</option>
                    </select>
                </label>
            </div>
        </section>

        <section class="mineos-surface">
            <div class="mineos-section">
                <div class="mineos-section-header">
                    <div>
                        <h3 class="mineos-section-title">{{ __('panel.validation.table.title') }}</h3>
                        <p class="mineos-section-copy">{{ __('panel.validation.table.copy') }}</p>
                    </div>
                </div>

                <div class="mineos-table-wrap">
                    <table class="mineos-table">
                        <thead>
                            <tr>
                                <th>{{ __('panel.validation.table.shift') }}</th>
                                <th>{{ __('panel.validation.table.front') }}</th>
                                <th>{{ __('panel.validation.table.supervisor') }}</th>
                                <th>{{ __('panel.validation.table.counts') }}</th>
                                <th>{{ __('panel.validation.table.state') }}</th>
                                <th>{{ __('panel.validation.table.review') }}</th>
                                <th>{{ __('panel.validation.table.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->getRows() as $row)
                                <tr class="align-top">
                                    <td>
                                        <div class="mineos-row-title">{{ $row['shift_code'] }}</div>
                                        <div class="mineos-row-meta">{{ $row['crew_name'] }}</div>
                                    </td>
                                    <td>{{ $row['front_id'] }}</td>
                                    <td>{{ $row['supervisor_name'] }}</td>
                                    <td class="text-xs">
                                        <div class="mineos-stack">
                                            <div>{{ __('panel.validation.counts.production') }}: {{ $row['productions_count'] }}</div>
                                            <div>{{ __('panel.validation.counts.incidents') }}: {{ $row['incidents_count'] }}</div>
                                            <div>{{ __('panel.validation.counts.evidence') }}: {{ $row['evidences_count'] }}</div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium
                                            @if ($row['validation_state'] === 'ready') mineos-badge mineos-badge-success
                                            @elseif ($row['validation_state'] === 'attention') mineos-badge mineos-badge-danger
                                            @else mineos-badge mineos-badge-warning @endif">
                                            {{ __('panel.validation.states.' . $row['validation_state']) }}
                                        </div>
                                        <div class="mineos-row-meta">{{ __('panel.validation.variance_notes.' . $row['variance_note']) }}</div>
                                    </td>
                                    <td class="text-xs">
                                        <div class="mineos-row-title">{{ __('panel.validation.decisions.' . $row['review_decision']) }}</div>
                                        <div class="mineos-row-meta">{{ $row['reviewed_by_name'] ?? __('panel.common.pending') }}</div>
                                        <div class="mineos-row-meta">{{ $row['reviewed_at'] ?? '' }}</div>
                                        @if ($row['review_notes'])
                                            <div class="mineos-row-meta">{{ $row['review_notes'] }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="mineos-btn-stack">
                                            <button
                                                type="button"
                                                wire:click="reviewShift({{ $row['id'] }}, 'approved')"
                                                class="mineos-btn mineos-btn-success"
                                            >
                                                {{ __('panel.validation.actions.approve') }}
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="reviewShift({{ $row['id'] }}, 'rework')"
                                                class="mineos-btn mineos-btn-warning"
                                            >
                                                {{ __('panel.validation.actions.rework') }}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</x-filament-panels::page>
