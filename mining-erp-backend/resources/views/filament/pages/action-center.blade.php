@php($metrics = $this->getMetrics())
@php($queues = $this->getQueues())
@php($criticalNotificationCount = $this->getCriticalNotificationCount())

<x-filament-panels::page>
    <div class="mineos-page-shell" wire:poll.20s>
        <section class="mineos-hero">
            <div>
                <p class="mineos-kicker">{{ __('panel.action_center.kicker') }}</p>
                <h1 class="mineos-hero-title">{{ __('panel.action_center.title') }}</h1>
                <p class="mineos-hero-copy">{{ __('panel.action_center.description') }}</p>
            </div>
        </section>

        @if ($criticalNotificationCount > 0)
            <section class="mineos-alert-banner mineos-alert-banner-danger">
                <strong>{{ __('panel.action_center.banner.title', ['count' => $criticalNotificationCount]) }}</strong>
                <span>{{ __('panel.action_center.banner.copy') }}</span>
            </section>
        @endif

        <section class="mineos-metric-grid">
            <article class="mineos-metric-card"><span>{{ __('panel.action_center.metrics.payments') }}</span><strong>{{ $metrics['payments'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.action_center.metrics.warehouse') }}</span><strong>{{ $metrics['warehouse'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.action_center.metrics.purchases') }}</span><strong>{{ $metrics['purchases'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.action_center.metrics.compliance') }}</span><strong>{{ $metrics['compliance'] }}</strong></article>
            <article class="mineos-metric-card"><span>{{ __('panel.action_center.metrics.notifications') }}</span><strong>{{ $metrics['notifications'] }}</strong></article>
        </section>

        <div class="mineos-grid-2">
            <section class="mineos-panel-card">
                <h2>{{ __('panel.action_center.sections.payments') }}</h2>
                <ul class="mineos-list">
                    @foreach ($queues['payments'] as $row)
                        <li>
                            <a href="{{ $this->getRowUrl('payments', $row) }}" class="mineos-row-link">
                                <span>{{ $row->line?->employee_name }} | {{ $row->line?->shift?->front_id ?? __('panel.common.na') }} | ${{ number_format((float) ($row->line?->final_amount ?? 0), 2) }}</span>
                                <span class="{{ $this->badgeClassForStatus($row->status) }}">{{ $row->status }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="mineos-panel-card">
                <h2>{{ __('panel.action_center.sections.warehouse') }}</h2>
                <ul class="mineos-list">
                    @foreach ($queues['warehouse'] as $row)
                        <li>
                            <a href="{{ $this->getRowUrl('warehouse', $row) }}" class="mineos-row-link">
                                <span>{{ $row->request_code }} | {{ $row->front_id ?? __('panel.common.na') }}</span>
                                <span class="{{ $this->badgeClassForStatus($row->status) }}">{{ $row->status }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="mineos-panel-card">
                <h2>{{ __('panel.action_center.sections.purchases') }}</h2>
                <ul class="mineos-list">
                    @foreach ($queues['purchases'] as $row)
                        <li>
                            <a href="{{ $this->getRowUrl('purchases', $row) }}" class="mineos-row-link">
                                <span>
                                    {{ $row->request_code }} | {{ $row->vendor_name ?? __('panel.common.na') }}
                                    @if ($row->status === 'approved' && (float) $row->estimated_total >= 25000 && blank($row->management_approved_at))
                                        | {{ __('panel.action_center.labels.management_review') }}
                                    @endif
                                </span>
                                <span class="{{ $this->badgeClassForStatus($row->status) }}">{{ $row->status }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="mineos-panel-card">
                <h2>{{ __('panel.action_center.sections.compliance') }}</h2>
                <ul class="mineos-list">
                    @foreach ($queues['compliance'] as $row)
                        <li>
                            <a href="{{ $this->getRowUrl('compliance', $row) }}" class="mineos-row-link">
                                <span>{{ $row->finding_type }} | {{ $row->front_id ?? __('panel.common.na') }}</span>
                                <span class="{{ $this->badgeClassForStatus($row->severity) }}">{{ $row->severity }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="mineos-panel-card">
                <h2>{{ __('panel.action_center.sections.notifications') }}</h2>
                <ul class="mineos-list">
                    @foreach ($queues['notifications'] as $row)
                        <li>
                            <a href="{{ $this->getRowUrl('notifications', $row) }}" class="mineos-row-link">
                                <span>{{ $row->title }}</span>
                                <span class="{{ $this->badgeClassForStatus($row->severity) }}">{{ $row->severity }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
</x-filament-panels::page>
