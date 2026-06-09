@php($summary = $this->getSummary())

<x-filament-panels::page>
    <div class="mineos-page-shell">
        <section class="mineos-hero">
            <div>
                <p class="mineos-kicker">{{ __('panel.supply_chain_reporting.kicker') }}</p>
                <h1 class="mineos-hero-title">{{ __('panel.supply_chain_reporting.title') }}</h1>
                <p class="mineos-hero-copy">{{ __('panel.supply_chain_reporting.description') }}</p>
            </div>
        </section>

        <section class="mineos-metric-grid">
            <article class="mineos-metric-card"><span>{{ __('panel.supply_chain_reporting.metrics.approved_requisitions') }}</span><strong>{{ $summary['approved_requisitions'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.supply_chain_reporting.metrics.dispatched_requisitions') }}</span><strong>{{ $summary['dispatched_requisitions'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.supply_chain_reporting.metrics.pending_purchases') }}</span><strong>{{ $summary['pending_purchases'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.supply_chain_reporting.metrics.ordered_purchases') }}</span><strong>{{ $summary['ordered_purchases'] }}</strong></article>
        </section>

        <section class="mineos-panel-card">
            <div class="mineos-section-heading">
                <div>
                    <p class="mineos-kicker">{{ __('panel.supply_chain_reporting.fronts.kicker') }}</p>
                    <h2>{{ __('panel.supply_chain_reporting.fronts.title') }}</h2>
                </div>
            </div>

            <div class="mineos-table-wrap">
                <table class="mineos-table">
                    <thead>
                        <tr>
                            <th>{{ __('panel.supply_chain_reporting.fronts.front') }}</th>
                            <th>{{ __('panel.supply_chain_reporting.fronts.requisitions') }}</th>
                            <th>{{ __('panel.supply_chain_reporting.fronts.pending') }}</th>
                            <th>{{ __('panel.supply_chain_reporting.fronts.received') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['front_totals'] as $row)
                            <tr>
                                <td>{{ $row['front_id'] }}</td>
                                <td>{{ $row['requisitions'] }}</td>
                                <td>{{ $row['pending'] }}</td>
                                <td>{{ $row['received'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
