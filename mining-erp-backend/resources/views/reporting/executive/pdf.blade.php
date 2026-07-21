<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('panel.reporting.title') }} PDF</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #0f172a;
            font-size: 11px;
            margin: 22px;
        }

        .page-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }

        .eyebrow {
            font-size: 9px;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: #475569;
        }

        h1 {
            margin: 6px 0 8px;
            font-size: 26px;
        }

        .subtitle,
        .meta {
            color: #475569;
            margin: 0;
        }

        .metrics {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px;
            margin: 0 0 18px;
        }

        .metric {
            width: 25%;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 12px;
            vertical-align: top;
        }

        .metric-label {
            color: #475569;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .metric-value {
            display: block;
            margin-top: 6px;
            font-size: 22px;
            font-weight: 700;
        }

        .section {
            margin-top: 18px;
        }

        .section h2 {
            margin: 0 0 8px;
            font-size: 14px;
        }

        .filters {
            width: 100%;
            border-collapse: collapse;
        }

        .filters td {
            padding: 5px 8px;
            border: 1px solid #e2e8f0;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        table.data th,
        table.data td {
            border: 1px solid #cbd5e1;
            padding: 6px 7px;
            text-align: left;
        }

        table.data th {
            background: #e2e8f0;
            font-size: 10px;
            text-transform: uppercase;
        }

        .mono {
            font-family: DejaVu Sans Mono, monospace;
        }

        .muted {
            color: #64748b;
        }
    </style>
</head>
<body>
    @php
        [$trendStart, $trendEnd] = $hero['trend_span'];
        $topFront = $hero['top_front'];
    @endphp

    <div class="page-header">
        <div class="eyebrow">{{ __('panel.reporting.kicker') }}</div>
        <h1>{{ __('panel.reporting.title') }}</h1>
        <p class="subtitle">{{ __('panel.reporting.description') }}</p>
        <p class="meta">Generado: {{ $generatedAt->format('Y-m-d H:i') }}</p>
    </div>

    <table class="metrics">
        <tr>
            <td class="metric">
                <div class="metric-label">{{ __('panel.reporting.metrics.shifts.label') }}</div>
                <span class="metric-value">{{ $metrics['shifts'] }}</span>
                <div class="muted">{{ __('panel.reporting.metrics.shifts.copy') }}</div>
            </td>
            <td class="metric">
                <div class="metric-label">{{ __('panel.reporting.metrics.closure_rate.label') }}</div>
                <span class="metric-value">{{ $metrics['closure_rate'] }}%</span>
                <div class="muted">{{ __('panel.reporting.metrics.closure_rate.copy') }}</div>
            </td>
            <td class="metric">
                <div class="metric-label">{{ __('panel.reporting.metrics.evidence_gap.label') }}</div>
                <span class="metric-value">{{ $metrics['evidence_gap'] }}</span>
                <div class="muted">{{ __('panel.reporting.metrics.evidence_gap.copy') }}</div>
            </td>
            <td class="metric">
                <div class="metric-label">{{ __('panel.reporting.metrics.approved.label') }}</div>
                <span class="metric-value">{{ $metrics['approved'] }}</span>
                <div class="muted">{{ __('panel.reporting.metrics.approved.copy') }}</div>
            </td>
        </tr>
    </table>

    <div class="section">
        <h2>{{ __('panel.reporting.filters.title') }}</h2>
        <table class="filters">
            <tr>
                <td>{{ __('panel.reporting.filters.status') }}</td>
                <td class="mono">{{ $filters['status'] ?? __('panel.common.all') }}</td>
                <td>{{ __('panel.reporting.filters.front') }}</td>
                <td class="mono">{{ $filters['front_id'] ?? __('panel.common.all') }}</td>
                <td>Rango</td>
                <td class="mono">{{ $filters['date_from'] ?? __('panel.common.na') }} -> {{ $filters['date_to'] ?? __('panel.common.na') }}</td>
                <td>{{ __('panel.reporting.filters.evidence_gaps_only') }}</td>
                <td class="mono">{{ $filters['only_evidence_gaps'] ? 'true' : 'false' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2>Pulso ejecutivo</h2>
        <table class="filters">
            <tr>
                <td>Turnos / Abiertos / Cierre</td>
                <td class="mono">{{ $hero['shift_count'] }} / {{ $hero['open_count'] }} / {{ $hero['closure_rate'] }}%</td>
                <td>Tendencia</td>
                <td class="mono">{{ $trendStart ?? __('panel.common.na') }} -> {{ $trendEnd ?? __('panel.common.na') }}</td>
                <td>Frente lider</td>
                <td class="mono">{{ $topFront['front_id'] ?? __('panel.common.na') }}</td>
                <td>Mezcla del frente lider</td>
                <td class="mono">{{ $topFront['productions'] ?? 0 }} prod / {{ $topFront['closed'] ?? 0 }} cerrados / {{ $topFront['evidence_gap'] ?? 0 }} brechas</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2>{{ __('panel.reporting.front_summary.title') }}</h2>
        <table class="data">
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
                        <td class="mono">{{ $front['front_id'] }}</td>
                        <td>{{ $front['shifts'] }}</td>
                        <td>{{ $front['open'] }}</td>
                        <td>{{ $front['closed'] }}</td>
                        <td>{{ $front['productions'] }}</td>
                        <td>{{ $front['incidents'] }}</td>
                        <td>{{ $front['evidences'] }}</td>
                        <td>{{ $front['evidence_gap'] }}</td>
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

    <div class="section">
        <h2>{{ __('panel.reporting.trend.title') }}</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('panel.reporting.trend.day') }}</th>
                    <th>{{ __('panel.reporting.trend.shifts') }}</th>
                    <th>{{ __('panel.reporting.trend.closures') }}</th>
                    <th>{{ __('panel.reporting.trend.production') }}</th>
                    <th>{{ __('panel.resources.shifts.sections.incidents') }}</th>
                    <th>{{ __('panel.resources.shifts.sections.evidence') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($trend as $row)
                    <tr>
                        <td class="mono">{{ $row['day'] }}</td>
                        <td>{{ $row['shifts'] }}</td>
                        <td>{{ $row['closures'] }}</td>
                        <td>{{ $row['productions'] }}</td>
                        <td>{{ $row['incidents'] }}</td>
                        <td>{{ $row['evidences'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">{{ __('panel.common.na') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Bitacora de productividad</h2>
        <table class="data">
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
                        <td class="mono">{{ $row['metric_type'] }}</td>
                        <td class="mono">{{ $row['unit'] }}</td>
                        <td>{{ $row['entries'] }}</td>
                        <td>{{ $row['shifts'] }}</td>
                        <td>{{ $row['fronts'] }}</td>
                        <td class="mono">{{ number_format($row['total_quantity'], 2) }}</td>
                        <td class="mono">{{ number_format($row['average_quantity'], 2) }}</td>
                        <td class="mono">{{ $row['latest_entry_at'] ? \Illuminate\Support\Carbon::parse($row['latest_entry_at'])->format('Y-m-d H:i') : __('panel.common.na') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">{{ __('panel.common.na') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
