@extends('layouts.forge', [
    'pageTitle' => config('app.name', 'Mining ERP') . ' | Centro de mando',
    'navigation' => $navigation,
])

@section('content')
    <section class="forge-header">
        <div class="flex flex-col gap-3">
            <span class="forge-eyebrow">Consola web operativa</span>
            <h1 class="forge-title">Centro de mando backend</h1>
            <p class="forge-subtitle">
                Esta capa web no copia el export. Lo reinterpreta como consola operativa para el backend:
                paneles legibles, tablas densas, acciones claras y un sistema reusable listo para crecer.
            </p>
        </div>

        <div class="forge-button-row">
            <button type="button" class="forge-button">
                <span class="material-symbols-outlined text-[1rem]">schedule</span>
                Ultimo sync 24 ms
            </button>
            <a href="{{ route('operations.shifts.index') }}" class="forge-button">
                <span class="material-symbols-outlined text-[1rem]">precision_manufacturing</span>
                Abrir turnos
            </a>
            <a href="{{ route('operations.validation.index') }}" class="forge-button forge-button--primary">
                <span class="material-symbols-outlined text-[1rem]">analytics</span>
                Abrir validacion
            </a>
        </div>
    </section>

    <section class="forge-grid forge-grid--kpis">
        @foreach ($kpis as $kpi)
            <x-console.stat-card
                :title="$kpi['title']"
                :value="$kpi['value']"
                :suffix="$kpi['suffix']"
                :meta="$kpi['meta']"
                :tone="$kpi['tone']"
                :icon="$kpi['icon']"
            />
        @endforeach
    </section>

    <section class="forge-grid forge-grid--content">
        <x-console.panel title="Produccion vs validacion" subtitle="Brechas operativas para los siguientes flujos web">
            <x-slot:actions>
                <div class="forge-legend">
                    <span class="forge-legend__item">
                        <span class="forge-legend__swatch" style="--forge-tone: var(--forge-accent-strong)"></span>
                        Reportado
                    </span>
                    <span class="forge-legend__item">
                        <span class="forge-legend__swatch" style="--forge-tone: var(--forge-warning)"></span>
                        Validado
                    </span>
                </div>
            </x-slot:actions>

            <div class="forge-chart">
                @foreach ($validationBars as $bar)
                    <div class="forge-chart__column">
                        <div class="forge-chart__bars">
                            <div class="forge-chart__bar forge-accent-success" style="height: {{ $bar['reported'] }}%"></div>
                            <div class="forge-chart__bar forge-accent-warning" style="height: {{ $bar['validated'] }}%"></div>
                        </div>
                        <div class="forge-chart__label {{ $bar['flagged'] ? 'is-flagged' : '' }}">
                            sec_{{ strtolower($bar['sector']) }}
                        </div>
                    </div>
                @endforeach
            </div>
        </x-console.panel>

        <x-console.panel title="Salud del sistema" subtitle="Modulos y riesgos visibles desde el backend">
            <div class="forge-health-list">
                @foreach ($systemHealth as $item)
                    <article class="forge-health-item">
                        <span class="material-symbols-outlined text-[1.15rem] {{ $item['state'] === 'healthy' ? 'forge-accent-success' : 'forge-accent-warning' }}">
                            {{ $item['state'] === 'healthy' ? 'monitor_heart' : 'warning' }}
                        </span>
                        <div class="flex flex-col gap-1">
                            <strong>{{ $item['label'] }}</strong>
                            <span class="forge-health-item__detail forge-mono">{{ $item['detail'] }}</span>
                        </div>
                        <x-console.status-pill
                            :tone="$item['state'] === 'healthy' ? 'success' : 'warning'"
                            :label="$item['state'] === 'healthy' ? 'online' : 'watch'"
                        />
                    </article>
                @endforeach
            </div>
        </x-console.panel>
    </section>

    <x-console.panel title="Modulos web del backend" subtitle="Secciones reutilizables derivadas del diseno funcional en Laravel">
        <div class="forge-module-list">
            @foreach ($surfaceModules as $module)
                <article class="forge-module-item">
                    <strong>{{ $module['title'] }}</strong>
                    <p class="forge-module-item__detail">{{ $module['copy'] }}</p>
                </article>
            @endforeach
        </div>
    </x-console.panel>

    <x-console.panel title="Bitacora de validacion" subtitle="Tabla clara para revisar hallazgos operativos sin ruido visual">
        <x-slot:actions>
            <x-console.status-pill tone="success" icon="rule" label="probado" />
        </x-slot:actions>

        <div class="forge-table-wrap">
            <table class="forge-table">
                <thead>
                    <tr>
                        <th>Fecha y hora</th>
                        <th>Modulo</th>
                        <th>Actor</th>
                        <th>Variacion</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($operators as $row)
                        <tr>
                            <td class="forge-mono">{{ $row['timestamp'] }}</td>
                            <td>{{ $row['module'] }}</td>
                            <td>{{ $row['actor'] }}</td>
                            <td class="forge-mono">{{ $row['variance'] }}</td>
                            <td>
                                <x-console.status-pill
                                    :tone="$row['status'] === 'validated' ? 'success' : ($row['status'] === 'watch' ? 'warning' : 'danger')"
                                    :label="$row['status']"
                                />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-console.panel>
@endsection
