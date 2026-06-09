@extends('layouts.forge', [
    'pageTitle' => config('app.name', 'Mining ERP') . ' | Shift Console',
    'navigation' => $navigation,
    'searchValue' => 'shift_code, front_id, supervisor...',
])

@section('content')
    <section class="forge-header">
        <div class="flex flex-col gap-3">
            <span class="forge-eyebrow">Operations web console</span>
            <h1 class="forge-title">Shift capture command board</h1>
            <p class="forge-subtitle">
                Primera vista Laravel real sobre datos operativos. Resume turnos, producción e incidencias
                con una tabla densa y un filtro simple para avanzar después a conciliación y validación.
            </p>
        </div>

        <div class="forge-button-row">
            @foreach ($filters as $filter)
                @php
                    $isActive = $selectedStatus === $filter['value'];
                    $url = $filter['value'] === 'all'
                        ? route('operations.shifts.index')
                        : route('operations.shifts.index', ['status' => $filter['value']]);
                @endphp
                <a href="{{ $url }}" class="forge-button {{ $isActive ? 'forge-button--primary' : '' }}">
                    {{ $filter['label'] }}
                </a>
            @endforeach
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

    <x-console.panel title="Shift ledger" subtitle="Live Laravel surface backed by the current shifts table">
        <x-slot:actions>
            <x-console.status-pill
                :tone="$selectedStatus === 'closed' ? 'warning' : 'success'"
                :icon="$selectedStatus === 'closed' ? 'inventory' : 'bolt'"
                :label="$selectedStatus"
            />
        </x-slot:actions>

        @if ($shifts->isEmpty())
            <div class="forge-module-item">
                <strong>No shifts registered yet</strong>
                <p class="forge-module-item__detail">
                    Cuando el flujo móvil capture turnos, esta consola mostrará aquí el frente, supervisor,
                    conteo de incidencias, evidencias y registros de producción sin depender del API explorer.
                </p>
            </div>
        @else
            <div class="forge-table-wrap">
                <table class="forge-table">
                    <thead>
                        <tr>
                            <th>Shift</th>
                            <th>Front</th>
                            <th>Supervisor</th>
                            <th>Status</th>
                            <th>Incidents</th>
                            <th>Evidences</th>
                            <th>Production</th>
                            <th>Closed at</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($shifts as $shift)
                            <tr>
                                <td>
                                    <div class="flex flex-col gap-1">
                                        <a href="{{ route('operations.shifts.show', $shift) }}"><strong>{{ $shift->shift_code }}</strong></a>
                                        <span class="forge-health-item__detail forge-mono">{{ $shift->crew_name }}</span>
                                    </div>
                                </td>
                                <td class="forge-mono">{{ $shift->front_id }}</td>
                                <td>{{ $shift->supervisor_name }}</td>
                                <td>
                                    <x-console.status-pill
                                        :tone="$shift->status === 'open' ? 'warning' : 'success'"
                                        :label="$shift->status"
                                    />
                                </td>
                                <td class="forge-mono">{{ $shift->incidents_count }}</td>
                                <td class="forge-mono">{{ $shift->evidences_count }}</td>
                                <td class="forge-mono">{{ $shift->productions_count }}</td>
                                <td class="forge-mono">{{ $shift->closed_at?->format('Y-m-d H:i') ?? 'open' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="forge-pagination">
                {{ $shifts->links() }}
            </div>
        @endif
    </x-console.panel>
@endsection
