@extends('layouts.forge', [
    'pageTitle' => config('app.name', 'Mining ERP') . ' | Validation Console',
    'navigation' => $navigation,
    'searchValue' => 'front_id, shift_code, variance...',
])

@section('content')
    <section class="forge-header">
        <div class="flex flex-col gap-3">
            <span class="forge-eyebrow">Validation and reconciliation surface</span>
            <h1 class="forge-title">Operational validation command board</h1>
            <p class="forge-subtitle">
                Esta vista deriva un estado de conciliación usando los datos reales que ya existen:
                producción capturada, incidencias registradas y evidencia disponible por turno.
            </p>
        </div>

        <div class="forge-button-row">
            @foreach ($filters as $filter)
                @php
                    $isActive = $selectedState === $filter['value'];
                    $url = $filter['value'] === 'all'
                        ? route('operations.validation.index')
                        : route('operations.validation.index', ['state' => $filter['value']]);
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

    <section class="forge-grid forge-grid--content">
        <x-console.panel title="Validation ledger" subtitle="Derived state from the current shift, incident, evidence and production tables">
            <x-slot:actions>
                <x-console.status-pill
                    :tone="$selectedState === 'attention' ? 'warning' : 'success'"
                    :icon="$selectedState === 'attention' ? 'warning' : 'analytics'"
                    :label="$selectedState"
                />
            </x-slot:actions>

            @if ($rows->isEmpty())
                <div class="forge-module-item">
                    <strong>No validation rows for this filter</strong>
                    <p class="forge-module-item__detail">
                        Cambia el filtro o captura turnos y producción desde móvil para poblar esta tabla.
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
                                <th>Lifecycle</th>
                                <th>Validation</th>
                                <th>Review</th>
                                <th>Incidents</th>
                                <th>Evidences</th>
                                <th>Production</th>
                                <th>Variance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>
                                        <div class="flex flex-col gap-1">
                                            <strong>{{ $row['shift_code'] }}</strong>
                                            <span class="forge-health-item__detail forge-mono">{{ $row['crew_name'] }}</span>
                                        </div>
                                    </td>
                                    <td class="forge-mono">{{ $row['front_id'] }}</td>
                                    <td>{{ $row['supervisor_name'] }}</td>
                                    <td>
                                        <x-console.status-pill
                                            :tone="$row['status'] === 'closed' ? 'success' : 'warning'"
                                            :label="$row['status']"
                                        />
                                    </td>
                                    <td>
                                        <x-console.status-pill
                                            :tone="$row['validation_state'] === 'ready' ? 'success' : ($row['validation_state'] === 'attention' ? 'warning' : 'success')"
                                            :label="str_replace('_', ' ', $row['validation_state'])"
                                        />
                                    </td>
                                    <td>
                                        <div class="flex flex-col gap-1">
                                            <x-console.status-pill
                                                :tone="$row['review_decision'] === 'approved' ? 'success' : 'warning'"
                                                :label="$row['review_decision']"
                                            />
                                            @if ($row['reviewed_by_name'])
                                                <span class="forge-health-item__detail forge-mono">
                                                    {{ $row['reviewed_by_name'] }} / {{ $row['reviewed_at']?->format('Y-m-d H:i') }}
                                                </span>
                                            @endif
                                            @if ($row['review_notes'])
                                                <span class="forge-health-item__detail">{{ $row['review_notes'] }}</span>
                                            @endif

                                            @auth
                                                @if (auth()->user()->hasPermission('shift.validation.review'))
                                                    <form method="POST" action="{{ route('operations.validation.review', $row['id']) }}" class="forge-inline-form">
                                                        @csrf
                                                        <label class="forge-field">
                                                            <span class="forge-field__label">Decision</span>
                                                            <select name="decision" class="forge-input" required>
                                                                @foreach (['pending', 'approved', 'rework'] as $decision)
                                                                    <option value="{{ $decision }}" @selected($row['review_decision'] === $decision)>
                                                                        {{ $decision }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </label>
                                                        <label class="forge-field">
                                                            <span class="forge-field__label">Notes</span>
                                                            <textarea name="notes" rows="2" class="forge-input">{{ $row['review_notes'] }}</textarea>
                                                        </label>
                                                        <button type="submit" class="forge-button forge-button--primary">Save</button>
                                                    </form>
                                                @endif
                                            @endauth
                                        </div>
                                    </td>
                                    <td class="forge-mono">{{ $row['incidents_count'] }}</td>
                                    <td class="forge-mono">{{ $row['evidences_count'] }}</td>
                                    <td class="forge-mono">{{ $row['productions_count'] }}</td>
                                    <td class="forge-mono">{{ $row['variance_note'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-console.panel>

        <x-console.panel title="Front summary" subtitle="Simple aggregation to detect where reconciliation debt is accumulating first">
            @if ($frontSummary->isEmpty())
                <div class="forge-module-item">
                    <strong>No front aggregates yet</strong>
                    <p class="forge-module-item__detail">
                        Se llenará en cuanto existan turnos capturados con producción o incidencias.
                    </p>
                </div>
            @else
                <div class="forge-health-list">
                    @foreach ($frontSummary as $front)
                        <article class="forge-health-item">
                            <span class="material-symbols-outlined text-[1.15rem] {{ $front['attention'] > 0 ? 'forge-accent-warning' : 'forge-accent-success' }}">
                                {{ $front['attention'] > 0 ? 'warning' : 'verified' }}
                            </span>
                            <div class="flex flex-col gap-1">
                                <strong>{{ $front['front_id'] }}</strong>
                                <span class="forge-health-item__detail forge-mono">
                                    {{ $front['shifts'] }} shifts / {{ $front['production_entries'] }} production entries / {{ $front['ready'] }} ready / {{ $front['approved_reviews'] }} approved
                                </span>
                            </div>
                            <x-console.status-pill
                                :tone="$front['attention'] > 0 ? 'warning' : 'success'"
                                :label="$front['attention'] > 0 ? $front['attention'] . ' attention' : 'stable'"
                            />
                        </article>
                    @endforeach
                </div>
            @endif
        </x-console.panel>
    </section>
@endsection
