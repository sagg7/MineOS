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
            <article class="mineos-metric-card"><span>{{ __('panel.supply_chain_reporting.metrics.approved_requisitions') }}</span><strong>{{ $summary['metrics']['approved_requisitions'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.supply_chain_reporting.metrics.dispatched_requisitions') }}</span><strong>{{ $summary['metrics']['dispatched_requisitions'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.supply_chain_reporting.metrics.pending_purchases') }}</span><strong>{{ $summary['metrics']['pending_purchases'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.supply_chain_reporting.metrics.management_pending') }}</span><strong>{{ $summary['metrics']['management_pending'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.supply_chain_reporting.metrics.buyer_pending') }}</span><strong>{{ $summary['metrics']['buyer_pending'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.supply_chain_reporting.metrics.receiving_pending') }}</span><strong>{{ $summary['metrics']['receiving_pending'] }}</strong></article>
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
                            <th>{{ __('panel.supply_chain_reporting.fronts.purchases') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['front_totals'] as $row)
                            <tr>
                                <td>{{ $row['front_id'] }}</td>
                                <td>{{ $row['requisitions'] }}</td>
                                <td>{{ $row['pending'] }}</td>
                                <td>{{ $row['received'] }}</td>
                                <td>{{ $row['purchase_requests'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="mineos-panel-card">
            <div class="mineos-section-heading">
                <div>
                    <p class="mineos-kicker">{{ __('panel.supply_chain_reporting.blockers.kicker') }}</p>
                    <h2>{{ __('panel.supply_chain_reporting.blockers.title') }}</h2>
                </div>
            </div>

            <div class="mineos-table-wrap">
                <table class="mineos-table">
                    <thead>
                        <tr>
                            <th>{{ __('panel.supply_chain_reporting.blockers.code') }}</th>
                            <th>{{ __('panel.supply_chain_reporting.blockers.front') }}</th>
                            <th>{{ __('panel.supply_chain_reporting.blockers.stage') }}</th>
                            <th>{{ __('panel.supply_chain_reporting.blockers.vendor') }}</th>
                            <th>{{ __('panel.supply_chain_reporting.blockers.total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['blockers'] as $row)
                            <tr>
                                <td>{{ $row['request_code'] }}</td>
                                <td>{{ $row['front_id'] ?? __('panel.common.na') }}</td>
                                <td>{{ __('panel.supply_chain_reporting.blockers.stages.' . $row['stage']) }}</td>
                                <td>{{ $row['vendor_name'] ?? __('panel.common.na') }}</td>
                                <td>${{ number_format($row['estimated_total'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
