@extends('layouts.forge', [
    'pageTitle' => config('app.name', 'Mining ERP') . ' | ' . __('panel.reporting.navigation'),
    'navigation' => $navigation,
])

@php
    $topFront = $hero['top_front'];
    [$trendStart, $trendEnd] = $hero['trend_span'];
@endphp

@section('content')
    <section class="forge-header">
        <div class="flex flex-col gap-3">
            <span class="forge-eyebrow">{{ __('panel.reporting.kicker') }}</span>
            <h1 class="forge-title">{{ __('panel.reporting.title') }}</h1>
            <p class="forge-subtitle">{{ __('panel.reporting.description') }}</p>
        </div>

        <div class="forge-button-row">
            <a href="{{ route('reporting.executive.index', array_filter([...$filters, 'export' => 'csv'])) }}" class="forge-button forge-button--primary">
                {{ __('panel.common.export_csv') }}
            </a>
            <a href="{{ route('reporting.executive.index', array_filter([...$filters, 'export' => 'pdf'])) }}" class="forge-button">
                {{ __('panel.common.export_pdf') }}
            </a>
        </div>
    </section>

    <x-console.panel :title="__('panel.reporting.filters.title')" :subtitle="__('panel.reporting.filters.copy')">
        <form method="GET" action="{{ route('reporting.executive.index') }}" class="forge-form">
            <label class="forge-field">
                <span class="forge-field__label">{{ __('panel.reporting.filters.status') }}</span>
                <select name="status" class="forge-input">
                    <option value="">{{ __('panel.reporting.filters.all_statuses') }}</option>
                    <option value="open" @selected($filters['status'] === 'open')>{{ __('panel.reporting.filters.open') }}</option>
                    <option value="closed" @selected($filters['status'] === 'closed')>{{ __('panel.reporting.filters.closed') }}</option>
                </select>
            </label>
            <label class="forge-field">
                <span class="forge-field__label">{{ __('panel.reporting.filters.front') }}</span>
                <select name="front_id" class="forge-input">
                    <option value="">{{ __('panel.common.all') }}</option>
                    @foreach ($availableFronts as $front)
                        <option value="{{ $front }}" @selected($filters['front_id'] === $front)>{{ $front }}</option>
                    @endforeach
                </select>
            </label>
            <label class="forge-field">
                <span class="forge-field__label">{{ __('panel.reporting.filters.from') }}</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="forge-input">
            </label>
            <label class="forge-field">
                <span class="forge-field__label">{{ __('panel.reporting.filters.to') }}</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="forge-input">
            </label>
            <label class="forge-field">
                <span class="forge-field__label">{{ __('panel.reporting.metrics.evidence_gap.label') }}</span>
                <select name="only_evidence_gaps" class="forge-input">
                    <option value="0" @selected(! $filters['only_evidence_gaps'])>{{ __('panel.common.all') }}</option>
                    <option value="1" @selected($filters['only_evidence_gaps'])>{{ __('panel.reporting.filters.evidence_gaps_only') }}</option>
                </select>
            </label>
            <div class="forge-button-row">
                <button type="submit" class="forge-button forge-button--primary">Aplicar</button>
                <a href="{{ route('reporting.executive.index') }}" class="forge-button">Limpiar</a>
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

    <section class="forge-grid forge-grid--content">
        <x-console.panel title="Pulso ejecutivo" subtitle="Lectura corta del periodo actual antes de bajar al detalle">
            <div class="forge-detail-grid">
                <div class="forge-module-item">
                    <strong>Volumen observado</strong>
                    <p class="forge-module-item__detail">
                        {{ $hero['shift_count'] }} turnos / {{ $hero['open_count'] }} abiertos / {{ $hero['closure_rate'] }}% de cierre.
                    </p>
                </div>
                <div class="forge-module-item">
                    <strong>Ventana</strong>
                    <p class="forge-module-item__detail forge-mono">
                        {{ $trendStart ?? __('panel.common.na') }} @if($trendEnd && $trendEnd !== $trendStart)-> {{ $trendEnd }} @endif
                    </p>
                </div>
                <div class="forge-module-item">
                    <strong>Frente lider</strong>
                    <p class="forge-module-item__detail">
                        {{ $topFront['front_id'] ?? 'Sin frente dominante' }}
                    </p>
                    @if ($topFront)
                        <p class="forge-module-item__detail forge-mono">
                            {{ $topFront['productions'] }} producciones / {{ $topFront['closed'] }} cierres / {{ $topFront['evidence_gap'] }} brecha
                        </p>
                    @endif
                </div>
            </div>
        </x-console.panel>

        <x-console.panel :title="__('panel.reporting.trend.title')" :subtitle="__('panel.reporting.trend.copy')">
            @if ($trend->isEmpty())
                <div class="forge-module-item">
                    <strong>Sin filas de tendencia todavia.</strong>
                    <p class="forge-module-item__detail">Se poblara en cuanto existan turnos dentro del rango filtrado.</p>
                </div>
            @else
                <div class="forge-health-list">
                    @foreach ($trend as $row)
                        @php
                            $bar = max(8, (int) round(($row['productions'] / $trendPeak) * 100));
                        @endphp
                        <article class="forge-health-item">
                            <div class="flex flex-col gap-1 min-w-[8rem]">
                                <strong>{{ $row['day'] }}</strong>
                                <span class="forge-health-item__detail forge-mono">
                                    {{ $row['shifts'] }} {{ __('panel.reporting.trend.shifts') }} / {{ $row['closures'] }} {{ __('panel.reporting.trend.closures') }}
                                </span>
                            </div>
                            <div class="w-full">
                                <div class="w-full rounded-md border border-[var(--forge-border)] bg-[var(--forge-surface-muted)] p-1">
                                    <div
                                        class="h-3 rounded-sm bg-[var(--forge-accent-strong)]"
                                        style="width: {{ $bar }}%;"
                                    ></div>
                                </div>
                                <div class="mt-2 flex flex-wrap gap-3 text-sm text-[var(--forge-text-muted)]">
                                    <span class="forge-mono">{{ $row['productions'] }} prod</span>
                                    <span class="forge-mono">{{ $row['incidents'] }} inc</span>
                                    <span class="forge-mono">{{ $row['evidences'] }} evd</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-console.panel>
    </section>

    <section class="forge-grid forge-grid--content">
        <x-console.panel :title="__('panel.reporting.front_summary.title')" :subtitle="__('panel.reporting.front_summary.copy')">
            <div class="forge-table-wrap">
                <table class="forge-table">
                    <thead>
                        <tr>
                            <th>{{ __('panel.reporting.front_summary.front') }}</th>
                            <th>{{ __('panel.reporting.front_summary.shifts') }}</th>
                            <th>{{ __('panel.common.open') }}</th>
                            <th>{{ __('panel.reporting.front_summary.closed') }}</th>
                            <th>{{ __('panel.reporting.trend.production') }}</th>
                            <th>{{ __('panel.resources.shifts.sections.incidents') }}</th>
                            <th>{{ __('panel.resources.shifts.sections.evidence') }}</th>
                            <th>{{ __('panel.reporting.front_summary.gap') }}</th>
                            <th>{{ __('panel.reporting.front_summary.approved') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($frontSummary as $front)
                            <tr>
                                <td class="forge-mono">{{ $front['front_id'] }}</td>
                                <td>{{ $front['shifts'] }}</td>
                                <td>{{ $front['open'] }}</td>
                                <td>{{ $front['closed'] }}</td>
                                <td>{{ $front['productions'] }}</td>
                                <td>{{ $front['incidents'] }}</td>
                                <td>{{ $front['evidences'] }}</td>
                                <td>
                                    <x-console.status-pill
                                        :tone="$front['evidence_gap'] === 0 ? 'success' : 'warning'"
                                        :label="$front['evidence_gap'] === 0 ? __('panel.common.closed') : $front['evidence_gap'] . ' ' . __('panel.reporting.front_summary.gap')"
                                    />
                                </td>
                                <td>{{ $front['approved'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">{{ __('panel.common.na') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-console.panel>
    </section>

    <section class="forge-grid forge-grid--content">
        <x-console.panel title="Bitacora de productividad" subtitle="Vista agregada por metrica y unidad para lectura ejecutiva real de volumen, no solo conteo de registros">
            <div class="forge-table-wrap">
                <table class="forge-table">
                    <thead>
                        <tr>
                            <th>{{ __('panel.resources.shifts.fields.metric_type') }}</th>
                            <th>{{ __('panel.resources.shifts.fields.unit') }}</th>
                            <th>Entradas</th>
                            <th>{{ __('panel.reporting.front_summary.shifts') }}</th>
                            <th>{{ __('panel.resources.catalogs.fronts.plural') }}</th>
                            <th>Total</th>
                            <th>Promedio</th>
                            <th>Ultimo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($productivity as $row)
                            <tr>
                                <td class="forge-mono">{{ $row['metric_type'] }}</td>
                                <td class="forge-mono">{{ $row['unit'] }}</td>
                                <td>{{ $row['entries'] }}</td>
                                <td>{{ $row['shifts'] }}</td>
                                <td>{{ $row['fronts'] }}</td>
                                <td class="forge-mono">{{ number_format($row['total_quantity'], 2) }}</td>
                                <td class="forge-mono">{{ number_format($row['average_quantity'], 2) }}</td>
                                <td class="forge-mono">{{ $row['latest_entry_at'] ? \Illuminate\Support\Carbon::parse($row['latest_entry_at'])->format('Y-m-d H:i') : __('panel.common.na') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">{{ __('panel.common.na') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-console.panel>
    </section>
@endsection
