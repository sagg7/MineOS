@php($summary = $this->getSummary())

<x-filament-panels::page>
    <div class="mineos-page-shell">
        <section class="mineos-hero">
            <div>
                <p class="mineos-kicker">{{ __('panel.payroll_reporting.kicker') }}</p>
                <h1 class="mineos-hero-title">{{ __('panel.payroll_reporting.title') }}</h1>
                <p class="mineos-hero-copy">{{ __('panel.payroll_reporting.description') }}</p>
            </div>
        </section>

        <section class="mineos-metric-grid">
            <article class="mineos-metric-card"><span>{{ __('panel.payroll_reporting.metrics.draft') }}</span><strong>{{ $summary['draft_count'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.payroll_reporting.metrics.approved') }}</span><strong>{{ $summary['approved_count'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.payroll_reporting.metrics.final_total') }}</span><strong>${{ number_format($summary['final_total'], 2) }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.payroll_reporting.metrics.adjustment_total') }}</span><strong>${{ number_format($summary['adjustment_total'], 2) }}</strong></article>
        </section>

        <section class="mineos-panel-card">
            <div class="mineos-section-heading">
                <div>
                    <p class="mineos-kicker">{{ __('panel.payroll_reporting.fronts.kicker') }}</p>
                    <h2>{{ __('panel.payroll_reporting.fronts.title') }}</h2>
                </div>
            </div>

            <div class="mineos-table-wrap">
                <table class="mineos-table">
                    <thead>
                        <tr>
                            <th>{{ __('panel.payroll_reporting.fronts.front') }}</th>
                            <th>{{ __('panel.payroll_reporting.fronts.payments') }}</th>
                            <th>{{ __('panel.payroll_reporting.fronts.approved') }}</th>
                            <th>{{ __('panel.payroll_reporting.fronts.total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['front_totals'] as $row)
                            <tr>
                                <td>{{ $row['front_id'] }}</td>
                                <td>{{ $row['payments'] }}</td>
                                <td>{{ $row['approved'] }}</td>
                                <td>${{ number_format($row['final_total'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
