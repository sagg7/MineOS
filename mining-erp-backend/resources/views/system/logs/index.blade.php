@extends('layouts.forge', [
    'pageTitle' => config('app.name', 'Mining ERP') . ' | ' . __('panel.logs.navigation'),
    'navigation' => $navigation,
])

@section('content')
    <section class="forge-header">
        <div class="flex flex-col gap-3">
            <span class="forge-eyebrow">{{ __('panel.logs.kicker') }}</span>
            <h1 class="forge-title">{{ __('panel.logs.title') }}</h1>
            <p class="forge-subtitle">
                {{ __('panel.logs.table.copy') }} <span class="forge-mono">{{ $logPath }}</span>
            </p>
        </div>
    </section>

    <section class="forge-grid forge-grid--kpis">
        @foreach ($metrics as $metric)
            <x-console.stat-card
                :title="$metric['title']"
                :value="$metric['value']"
                :suffix="$metric['suffix']"
                :meta="$metric['meta']"
                :tone="$metric['tone']"
                :icon="$metric['icon']"
            />
        @endforeach
    </section>

    <x-console.panel :title="__('panel.logs.table.title')" :subtitle="__('panel.logs.description')">
        <div class="forge-table-wrap">
            <table class="forge-table">
                <thead>
                    <tr>
                        <th>{{ __('panel.logs.table.timestamp') }}</th>
                        <th>{{ __('panel.logs.table.level') }}</th>
                        <th>{{ __('panel.audit.table.module') }}</th>
                        <th>{{ __('panel.logs.table.event') }}</th>
                        <th>Contexto</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="forge-mono">{{ $entry['timestamp'] }}</td>
                            <td>
                                <x-console.status-pill
                                    :tone="in_array($entry['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true) ? 'danger' : ($entry['level'] === 'WARNING' ? 'warning' : 'success')"
                                    :label="strtolower($entry['level'])"
                                />
                            </td>
                            <td class="forge-mono">{{ $entry['module'] }}</td>
                            <td>{{ $entry['event'] }}</td>
                            <td class="forge-mono">{{ $entry['context'] ? json_encode($entry['context']) : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">{{ __('panel.logs.table.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-console.panel>
@endsection
