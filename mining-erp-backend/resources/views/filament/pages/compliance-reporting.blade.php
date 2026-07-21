@php($summary = $this->getSummary())

<x-filament-panels::page>
    <div class="mineos-page-shell">
        <section class="mineos-hero">
            <div>
                <p class="mineos-kicker">{{ __('panel.compliance_reporting.kicker') }}</p>
                <h1 class="mineos-hero-title">{{ __('panel.compliance_reporting.title') }}</h1>
                <p class="mineos-hero-copy">{{ __('panel.compliance_reporting.description') }}</p>
            </div>
        </section>

        <section class="mineos-metric-grid">
            <article class="mineos-metric-card"><span>{{ __('panel.compliance_reporting.metrics.open_findings') }}</span><strong>{{ $summary['metrics']['open_findings'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.compliance_reporting.metrics.critical_findings') }}</span><strong>{{ $summary['metrics']['critical_findings'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.compliance_reporting.metrics.pending_conciliations') }}</span><strong>{{ $summary['metrics']['pending_conciliations'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.compliance_reporting.metrics.conciliated_conciliations') }}</span><strong>{{ $summary['metrics']['conciliated_conciliations'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.compliance_reporting.metrics.topography_shift_links') }}</span><strong>{{ $summary['metrics']['topography_shift_links'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.compliance_reporting.metrics.safety_talks') }}</span><strong>{{ $summary['metrics']['safety_talks'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.compliance_reporting.metrics.onboarding_attendance') }}</span><strong>{{ $summary['metrics']['onboarding_attendance'] }}</strong></article>
        </section>

        <section class="mineos-panel-card">
            <div class="mineos-section-heading">
                <div>
                    <p class="mineos-kicker">{{ __('panel.compliance_reporting.fronts.kicker') }}</p>
                    <h2>{{ __('panel.compliance_reporting.fronts.title') }}</h2>
                </div>
            </div>

            <div class="mineos-table-wrap">
                <table class="mineos-table">
                    <thead>
                        <tr>
                            <th>{{ __('panel.compliance_reporting.fronts.front') }}</th>
                            <th>{{ __('panel.compliance_reporting.fronts.findings') }}</th>
                            <th>{{ __('panel.compliance_reporting.fronts.open') }}</th>
                            <th>{{ __('panel.compliance_reporting.fronts.critical') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['front_totals'] as $row)
                            <tr>
                                <td>{{ $row['front_id'] }}</td>
                                <td>{{ $row['findings'] }}</td>
                                <td>{{ $row['open'] }}</td>
                                <td>{{ $row['critical'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
