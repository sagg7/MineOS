<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('panel.payroll_acknowledgement_public.title') }}</title>
    <style>
        :root {
            color-scheme: light dark;
            --bg: #07111f;
            --panel: rgba(6, 24, 42, 0.84);
            --card: rgba(15, 36, 58, 0.78);
            --border: rgba(255, 255, 255, 0.12);
            --text: #eef4fb;
            --muted: #a8b7ca;
            --accent: #ff7a18;
            --accent-strong: #f25c05;
            --success: #19a974;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", system-ui, sans-serif;
            color: var(--text);
            background:
                linear-gradient(180deg, rgba(2, 8, 17, 0.18), rgba(2, 8, 17, 0.88)),
                radial-gradient(circle at top, rgba(255, 122, 24, 0.24), transparent 28%),
                url("https://images.unsplash.com/photo-1513828583688-c52646db42da?auto=format&fit=crop&w=1600&q=80") center/cover no-repeat fixed;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .shell {
            width: min(960px, 100%);
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 20px;
        }
        .panel, .summary {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 28px;
            backdrop-filter: blur(18px);
            box-shadow: 0 24px 80px rgba(0, 0, 0, 0.28);
        }
        .panel { padding: 28px; }
        .summary { padding: 24px; }
        .eyebrow {
            display: inline-flex;
            padding: 8px 12px;
            border-radius: 999px;
            background: rgba(255,255,255,0.08);
            color: #ffd0ad;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
        }
        h1 { margin: 18px 0 10px; font-size: clamp(2rem, 5vw, 3rem); line-height: 1.05; }
        p { color: var(--muted); line-height: 1.6; }
        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-top: 22px;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 16px;
        }
        .label {
            display: block;
            color: var(--muted);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .08em;
            margin-bottom: 8px;
        }
        .value { font-size: 1.1rem; font-weight: 700; }
        .totals {
            margin-top: 18px;
            display: grid;
            gap: 10px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255,255,255,0.04);
            border: 1px solid var(--border);
            padding: 12px 14px;
            border-radius: 16px;
        }
        .bonus-list {
            margin: 18px 0 0;
            padding: 0;
            list-style: none;
            display: grid;
            gap: 12px;
        }
        .bonus-item {
            background: rgba(255,255,255,0.04);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 14px;
        }
        .actions {
            margin-top: 24px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }
        .btn {
            appearance: none;
            border: none;
            border-radius: 16px;
            padding: 15px 22px;
            background: linear-gradient(135deg, var(--accent), var(--accent-strong));
            color: white;
            font-weight: 800;
            cursor: pointer;
            text-decoration: none;
        }
        .btn[disabled] {
            opacity: .55;
            cursor: default;
        }
        .status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 999px;
            padding: 10px 14px;
            background: rgba(25, 169, 116, 0.14);
            border: 1px solid rgba(25, 169, 116, 0.35);
            color: #bdf6dd;
            font-weight: 700;
        }
        .flash {
            margin-top: 18px;
            padding: 14px 16px;
            border-radius: 16px;
            background: rgba(25, 169, 116, 0.16);
            border: 1px solid rgba(25, 169, 116, 0.34);
            color: #d5ffef;
        }
        .small {
            font-size: .92rem;
            color: var(--muted);
        }
        @media (max-width: 860px) {
            .shell { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
@php
    $line = $acknowledgement->line;
    $run = $line?->run;
    $shift = $line?->shift;
    $bonuses = $line?->bonuses ?? collect();
@endphp
<div class="shell">
    <section class="panel">
        <span class="eyebrow">{{ __('panel.payroll_acknowledgement_public.eyebrow') }}</span>
        <h1>{{ __('panel.payroll_acknowledgement_public.heading') }}</h1>
        <p>{{ __('panel.payroll_acknowledgement_public.description') }}</p>

        @if (session('status'))
            <div class="flash">{{ session('status') }}</div>
        @endif

        <div class="grid">
            <div class="card">
                <span class="label">{{ __('panel.payroll_acknowledgement_public.employee') }}</span>
                <div class="value">{{ $line?->employee_name ?? __('panel.common.na') }}</div>
            </div>
            <div class="card">
                <span class="label">{{ __('panel.payroll_acknowledgement_public.run') }}</span>
                <div class="value">#{{ $run?->id ?? __('panel.common.na') }}</div>
            </div>
            <div class="card">
                <span class="label">{{ __('panel.payroll_acknowledgement_public.period') }}</span>
                <div class="value">{{ $run?->period?->name ?? __('panel.common.na') }}</div>
            </div>
            <div class="card">
                <span class="label">{{ __('panel.payroll_acknowledgement_public.front') }}</span>
                <div class="value">{{ $shift?->front_id ?? __('panel.common.na') }}</div>
            </div>
        </div>

        <div class="totals">
            <div class="total-row">
                <span>{{ __('panel.payroll_acknowledgement_public.base_amount') }}</span>
                <strong>${{ number_format((float) ($line?->base_amount ?? 0), 2) }}</strong>
            </div>
            <div class="total-row">
                <span>{{ __('panel.payroll_acknowledgement_public.bonus_amount') }}</span>
                <strong>${{ number_format((float) ($line?->bonus_amount ?? 0), 2) }}</strong>
            </div>
            <div class="total-row">
                <span>{{ __('panel.payroll_acknowledgement_public.adjustment_amount') }}</span>
                <strong>${{ number_format((float) ($line?->adjustment_amount ?? 0), 2) }}</strong>
            </div>
            <div class="total-row">
                <span>{{ __('panel.payroll_acknowledgement_public.final_amount') }}</span>
                <strong>${{ number_format((float) ($line?->final_amount ?? 0), 2) }}</strong>
            </div>
        </div>

        @if (filled($line?->calculation_context))
            <div class="card" style="margin-top: 18px;">
                <span class="label">{{ __('panel.payroll_acknowledgement_public.context') }}</span>
                <div class="small">{{ $line?->calculation_context }}</div>
            </div>
        @endif

        <div class="actions">
            @if ($acknowledgement->status === 'signed')
                <span class="status">{{ __('panel.payroll_acknowledgement_public.signed_badge') }}</span>
            @else
                <form method="post" action="{{ route('payroll.acknowledgements.sign', ['token' => $acknowledgement->signature_token]) }}">
                    @csrf
                    <button type="submit" class="btn">{{ __('panel.payroll_acknowledgement_public.sign_action') }}</button>
                </form>
            @endif

            <span class="small">
                {{ __('panel.payroll_acknowledgement_public.delivery_hint', ['channel' => $acknowledgement->delivery_channel, 'target' => $acknowledgement->delivery_target ?? __('panel.common.na')]) }}
            </span>
        </div>
    </section>

    <aside class="summary">
        <span class="eyebrow">{{ __('panel.payroll_acknowledgement_public.summary_eyebrow') }}</span>
        <h2 style="margin: 18px 0 10px;">{{ __('panel.payroll_acknowledgement_public.summary_title') }}</h2>
        <p>{{ __('panel.payroll_acknowledgement_public.summary_copy') }}</p>

        @if ($bonuses->isNotEmpty())
            <ul class="bonus-list">
                @foreach ($bonuses as $bonus)
                    <li class="bonus-item">
                        <strong>{{ $bonus->title ?: __('panel.common.na') }}</strong>
                        <div class="small">${{ number_format((float) $bonus->amount, 2) }}</div>
                        <p style="margin: 8px 0 0;">{{ $bonus->justification }}</p>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="card" style="margin-top: 18px;">
                <span class="label">{{ __('panel.payroll_acknowledgement_public.no_bonus_title') }}</span>
                <div class="small">{{ __('panel.payroll_acknowledgement_public.no_bonus_copy') }}</div>
            </div>
        @endif

        <div class="card" style="margin-top: 18px;">
            <span class="label">{{ __('panel.payroll_acknowledgement_public.audit_title') }}</span>
            <div class="small">
                {{ __('panel.payroll_acknowledgement_public.audit_copy', [
                    'delivered_at' => $acknowledgement->delivered_at?->format('Y-m-d H:i') ?? __('panel.common.na'),
                    'signed_at' => $acknowledgement->signed_at?->format('Y-m-d H:i') ?? __('panel.common.na'),
                ]) }}
            </div>
        </div>
    </aside>
</div>
</body>
</html>
