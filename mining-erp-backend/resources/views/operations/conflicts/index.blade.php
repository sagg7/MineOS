@extends('layouts.forge', [
    'pageTitle' => config('app.name', 'Mining ERP') . ' | Conflict Center',
    'navigation' => $navigation,
])

@php
    $labelFor = fn (string $type): string => match ($type) {
        'production' => 'production',
        'incident' => 'incident',
        'evidence' => 'evidence',
        'validation' => 'validation',
        'close' => 'close',
        default => $type,
    };
@endphp

@section('content')
    <section class="forge-header">
        <div class="flex flex-col gap-3">
            <span class="forge-eyebrow">Offline sync reconciliation</span>
            <h1 class="forge-title">Conflict command board</h1>
            <p class="forge-subtitle">
                Conflictos recientes de revision leidos desde <span class="forge-mono">{{ $logPath }}</span>.
                Cada fila representa una operacion descartada por desfase entre la revision cliente y el estado actual del turno.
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

    <x-console.panel title="Conflict ledger" subtitle="Recent shift revision conflicts captured in the structured event ledger">
        <div class="forge-table-wrap">
            <table class="forge-table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Shift</th>
                        <th>Operation</th>
                        <th>Client revision</th>
                        <th>Server revision</th>
                        <th>Message</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="forge-mono">{{ $entry['timestamp'] }}</td>
                            <td>
                                <div class="flex flex-col gap-1">
                                    @if ($entry['shift_id'])
                                        <a href="{{ route('operations.shifts.show', $entry['shift_id']) }}">
                                            <strong>{{ $entry['shift_code'] }}</strong>
                                        </a>
                                    @else
                                        <strong>{{ $entry['shift_code'] }}</strong>
                                    @endif
                                    @if ($entry['shift_id'])
                                        <span class="forge-health-item__detail forge-mono">#{{ $entry['shift_id'] }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <x-console.status-pill tone="warning" :label="$labelFor($entry['operation_type'])" />
                            </td>
                            <td class="forge-mono">{{ $entry['client_revision'] ?? '-' }}</td>
                            <td class="forge-mono">{{ $entry['current_revision'] ?? '-' }}</td>
                            <td>{{ $entry['message'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">No shift sync conflicts recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-console.panel>
@endsection
