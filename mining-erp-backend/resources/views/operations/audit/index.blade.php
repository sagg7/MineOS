@extends('layouts.forge', [
    'pageTitle' => config('app.name', 'Mining ERP') . ' | Operations Audit',
    'navigation' => $navigation,
])

@section('content')
    <section class="forge-header">
        <div class="flex flex-col gap-3">
            <span class="forge-eyebrow">Operational audit trail</span>
            <h1 class="forge-title">Audit explorer</h1>
            <p class="forge-subtitle">
                Filtro navegable sobre <span class="forge-mono">{{ $logPath }}</span> para eventos de auth y operaciones.
                Sirve para reconstruir quien hizo que, en que modulo y en que fecha.
            </p>
        </div>
    </section>

    <x-console.panel title="Audit filters" subtitle="Reduce the slice by module, event, actor or date range">
        <form method="GET" action="{{ route('operations.audit.index') }}" class="forge-form">
            <label class="forge-field">
                <span class="forge-field__label">Modulo</span>
                <select name="module" class="forge-input">
                    <option value="">Todos</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module }}" @selected($filters['module'] === $module)>{{ $module }}</option>
                    @endforeach
                </select>
            </label>
            <label class="forge-field">
                <span class="forge-field__label">Evento</span>
                <select name="event" class="forge-input">
                    <option value="">Todos</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}" @selected($filters['event'] === $event)>{{ $event }}</option>
                    @endforeach
                </select>
            </label>
            <label class="forge-field">
                <span class="forge-field__label">Actor</span>
                <input
                    type="text"
                    name="user"
                    value="{{ $filters['user'] }}"
                    class="forge-input"
                    placeholder="email o user_id"
                >
            </label>
            <label class="forge-field">
                <span class="forge-field__label">Fecha desde</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="forge-input">
            </label>
            <label class="forge-field">
                <span class="forge-field__label">Fecha hasta</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="forge-input">
            </label>
            <div class="forge-button-row">
                <button type="submit" class="forge-button forge-button--primary">Aplicar filtros</button>
                <a href="{{ route('operations.audit.index') }}" class="forge-button">Limpiar</a>
            </div>
        </form>
    </x-console.panel>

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

    <x-console.panel title="Audit ledger" subtitle="Latest matching rows from the structured auth and operations ledger">
        <div class="forge-table-wrap">
            <table class="forge-table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Level</th>
                        <th>Module</th>
                        <th>Event</th>
                        <th>Actor</th>
                        <th>Context</th>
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
                            <td class="forge-mono">{{ $entry['actor'] ?? '-' }}</td>
                            <td class="forge-mono">{{ $entry['context'] ? json_encode($entry['context']) : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">No audit entries match the current filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-console.panel>
@endsection
