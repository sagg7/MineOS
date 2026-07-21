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
            <article class="mineos-metric-card"><span>{{ __('panel.payroll_reporting.metrics.draft') }}</span><strong>{{ $summary['metrics']['draft_runs'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.payroll_reporting.metrics.approved') }}</span><strong>{{ $summary['metrics']['authorized_runs'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.payroll_reporting.metrics.pending_signatures') }}</span><strong>{{ $summary['metrics']['pending_signatures'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.payroll_reporting.metrics.signed_signatures') }}</span><strong>{{ $summary['metrics']['signed_signatures'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.payroll_reporting.metrics.final_total') }}</span><strong>${{ number_format($summary['metrics']['final_total'], 2) }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.payroll_reporting.metrics.adjustment_total') }}</span><strong>${{ number_format($summary['metrics']['adjustment_total'], 2) }}</strong></article>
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
                            <th>{{ __('panel.payroll_reporting.fronts.bonus_total') }}</th>
                            <th>{{ __('panel.payroll_reporting.fronts.total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['front_totals'] as $row)
                            <tr>
                                <td>{{ $row['front_id'] }}</td>
                                <td>{{ $row['payments'] }}</td>
                                <td>{{ $row['approved'] }}</td>
                                <td>${{ number_format($row['bonus_total'], 2) }}</td>
                                <td>${{ number_format($row['final_total'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="mineos-panel-card">
            <div class="mineos-section-heading">
                <div>
                    <p class="mineos-kicker">{{ __('panel.payroll_reporting.signatures.kicker') }}</p>
                    <h2>{{ __('panel.payroll_reporting.signatures.title') }}</h2>
                </div>
            </div>

            <div class="mineos-table-wrap">
                <table class="mineos-table">
                    <thead>
                        <tr>
                            <th>{{ __('panel.payroll_reporting.signatures.run') }}</th>
                            <th>{{ __('panel.payroll_reporting.signatures.employee') }}</th>
                            <th>{{ __('panel.payroll_reporting.signatures.front') }}</th>
                            <th>{{ __('panel.payroll_reporting.signatures.total') }}</th>
                            <th>{{ __('panel.payroll_reporting.signatures.channel') }}</th>
                            <th>{{ __('panel.payroll_reporting.signatures.delivered_at') }}</th>
                            <th>{{ __('panel.payroll_reporting.signatures.reminders') }}</th>
                            <th>{{ __('panel.payroll_reporting.signatures.link') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['signature_queue'] as $row)
                            <tr>
                                <td>#{{ $row['run_id'] }}</td>
                                <td>{{ $row['employee_name'] }}</td>
                                <td>{{ $row['front_id'] ?? __('panel.common.na') }}</td>
                                <td>${{ number_format($row['final_amount'], 2) }}</td>
                                <td>{{ $row['delivery_channel'] ?? __('panel.common.na') }}</td>
                                <td>{{ $row['delivered_at'] ?? __('panel.common.na') }}</td>
                                <td>{{ $row['reminder_count'] }}</td>
                                <td><a href="{{ $row['public_url'] }}" target="_blank" rel="noreferrer">{{ __('panel.payroll_reporting.signatures.open_link') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
