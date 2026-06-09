@extends('layouts.forge', [
    'pageTitle' => config('app.name', 'Mining ERP') . ' | Shift ' . $shift->shift_code,
    'navigation' => $navigation,
    'searchValue' => $shift->shift_code . ', ' . $shift->front_id . ', ' . $shift->supervisor_name,
])

@section('content')
    <section class="forge-header">
        <div class="flex flex-col gap-3">
            <span class="forge-eyebrow">Shift detail surface</span>
            <h1 class="forge-title">{{ $shift->shift_code }} / {{ $shift->front_id }}</h1>
            <p class="forge-subtitle">
                Vista de contexto completo para revisar el turno sin depender del API raw:
                supervisor, cuadrilla, incidencias, evidencias, producción y decisión de validación.
            </p>
        </div>

        <div class="forge-button-row">
            <a href="{{ route('operations.shifts.index') }}" class="forge-button">
                <span class="material-symbols-outlined text-[1rem]">arrow_back</span>
                Back to ledger
            </a>
            <a href="{{ route('operations.validation.index') }}" class="forge-button forge-button--primary">
                <span class="material-symbols-outlined text-[1rem]">analytics</span>
                Open validation board
            </a>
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
        <x-console.panel title="Shift overview" subtitle="Primary operational attributes and derived validation readiness">
            <div class="forge-detail-grid">
                <div class="forge-module-item">
                    <strong>Supervisor</strong>
                    <p class="forge-module-item__detail">{{ $shift->supervisor_name }}</p>
                </div>
                <div class="forge-module-item">
                    <strong>Crew</strong>
                    <p class="forge-module-item__detail forge-mono">{{ $shift->crew_name }}</p>
                </div>
                <div class="forge-module-item">
                    <strong>Status</strong>
                    <p class="forge-module-item__detail">
                        <x-console.status-pill :tone="$shift->status === 'closed' ? 'success' : 'warning'" :label="$shift->status" />
                    </p>
                </div>
                <div class="forge-module-item">
                    <strong>Validation readiness</strong>
                    <p class="forge-module-item__detail">
                        <x-console.status-pill :tone="$validationState === 'ready' ? 'success' : 'warning'" :label="str_replace('_', ' ', $validationState)" />
                    </p>
                    <p class="forge-module-item__detail forge-mono">{{ $varianceNote }}</p>
                </div>
            </div>

            @if ($shift->notes)
                <div class="forge-module-item">
                    <strong>Shift notes</strong>
                    <p class="forge-module-item__detail">{{ $shift->notes }}</p>
                </div>
            @endif
        </x-console.panel>

        <x-console.panel title="Validation review" subtitle="Current persisted review plus direct action when the user has permission">
            <div class="forge-health-list">
                <article class="forge-health-item">
                    <span class="material-symbols-outlined text-[1.15rem] {{ $shift->validation?->decision === 'approved' ? 'forge-accent-success' : 'forge-accent-warning' }}">
                        {{ $shift->validation?->decision === 'approved' ? 'verified' : 'pending_actions' }}
                    </span>
                    <div class="flex flex-col gap-1">
                        <strong>{{ $shift->validation?->decision ?? 'pending' }}</strong>
                        <span class="forge-health-item__detail forge-mono">
                            {{ $shift->validation?->reviewer?->name ?? 'No reviewer yet' }}
                            @if ($shift->validation?->reviewed_at)
                                / {{ $shift->validation->reviewed_at->format('Y-m-d H:i') }}
                            @endif
                        </span>
                        @if ($shift->validation?->notes)
                            <span class="forge-health-item__detail">{{ $shift->validation->notes }}</span>
                        @endif
                    </div>
                </article>
            </div>

            @auth
                @if (auth()->user()->hasPermission('shift.validation.review'))
                    <form method="POST" action="{{ route('operations.validation.review', $shift) }}" class="forge-form">
                        @csrf
                        <label class="forge-field">
                            <span class="forge-field__label">Decision</span>
                            <select name="decision" class="forge-input" required>
                                @foreach (['pending', 'approved', 'rework'] as $decision)
                                    <option value="{{ $decision }}" @selected(($shift->validation?->decision ?? 'pending') === $decision)>
                                        {{ $decision }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="forge-field">
                            <span class="forge-field__label">Notes</span>
                            <textarea name="notes" rows="4" class="forge-input">{{ $shift->validation?->notes }}</textarea>
                        </label>

                        <div class="forge-button-row">
                            <button type="submit" class="forge-button forge-button--primary">
                                <span class="material-symbols-outlined text-[1rem]">save</span>
                                Save review
                            </button>
                        </div>
                    </form>
                @endif
            @endauth
        </x-console.panel>
    </section>

    @auth
        <section class="forge-grid forge-grid--content">
            @if (auth()->user()->hasPermission('shift.capture.production'))
                <x-console.panel title="Register production" subtitle="Basic web capture for operators and supervisors">
                    <form method="POST" action="{{ route('operations.shifts.production.store', $shift) }}" class="forge-form">
                        @csrf
                        <label class="forge-field">
                            <span class="forge-field__label">Metric type</span>
                            <select name="metric_type" class="forge-input" required>
                                @foreach (['volume' => 'Volume', 'advance' => 'Advance', 'equipment_hours' => 'Equipment hours'] as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="forge-field">
                            <span class="forge-field__label">Quantity</span>
                            <input type="number" step="0.01" min="0.01" name="quantity" class="forge-input" required>
                        </label>
                        <label class="forge-field">
                            <span class="forge-field__label">Unit</span>
                            <select name="unit" class="forge-input" required>
                                @foreach (['m3', 'meters', 'hours'] as $unit)
                                    <option value="{{ $unit }}">{{ $unit }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="forge-field">
                            <span class="forge-field__label">Notes</span>
                            <textarea name="notes" rows="3" class="forge-input"></textarea>
                        </label>
                        <div class="forge-button-row">
                            <button type="submit" class="forge-button forge-button--primary">Save production</button>
                        </div>
                    </form>
                </x-console.panel>
            @endif

            @if (auth()->user()->hasPermission('shift.capture.incident'))
                <x-console.panel title="Register incident" subtitle="Quick operational issue capture without leaving the detail context">
                    <form method="POST" action="{{ route('operations.shifts.incident.store', $shift) }}" class="forge-form">
                        @csrf
                        <label class="forge-field">
                            <span class="forge-field__label">Category</span>
                            <select name="category" class="forge-input" required>
                                @foreach (['safety', 'operations', 'maintenance'] as $category)
                                    <option value="{{ $category }}">{{ $category }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="forge-field">
                            <span class="forge-field__label">Description</span>
                            <textarea name="description" rows="4" class="forge-input" required></textarea>
                        </label>
                        <label class="forge-field">
                            <span class="forge-field__label">Sensitive</span>
                            <select name="is_sensitive" class="forge-input">
                                <option value="0">No</option>
                                <option value="1">Yes</option>
                            </select>
                        </label>
                        <div class="forge-button-row">
                            <button type="submit" class="forge-button forge-button--primary">Save incident</button>
                        </div>
                    </form>
                </x-console.panel>
            @endif
        </section>

        @if (auth()->user()->hasPermission('shift.capture.evidence'))
            <x-console.panel title="Upload evidence" subtitle="Attach a file to the shift or to a specific incident">
                <form method="POST" action="{{ route('operations.shifts.evidence.store', $shift) }}" enctype="multipart/form-data" class="forge-form">
                    @csrf
                    <label class="forge-field">
                        <span class="forge-field__label">File</span>
                        <input type="file" name="file" class="forge-input" required>
                    </label>
                    <label class="forge-field">
                        <span class="forge-field__label">Incident</span>
                        <select name="shift_incident_id" class="forge-input">
                            <option value="">General shift evidence</option>
                            @foreach ($shift->incidents as $incident)
                                <option value="{{ $incident->id }}">#{{ $incident->id }} · {{ $incident->category }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="forge-button-row">
                        <button type="submit" class="forge-button forge-button--primary">Upload evidence</button>
                    </div>
                </form>
            </x-console.panel>
        @endif
    @endauth

    <section class="forge-grid forge-grid--content">
        <x-console.panel title="Production entries" subtitle="Captured output records used for later reconciliation">
            @if ($shift->productions->isEmpty())
                <div class="forge-module-item">
                    <strong>No production entries yet</strong>
                    <p class="forge-module-item__detail">This shift cannot be approved until production is registered.</p>
                </div>
            @else
                <div class="forge-table-wrap">
                    <table class="forge-table">
                        <thead>
                            <tr>
                                <th>Metric</th>
                                <th>Quantity</th>
                                <th>Unit</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($shift->productions as $production)
                                <tr>
                                    <td class="forge-mono">{{ $production->metric_type }}</td>
                                    <td class="forge-mono">{{ number_format((float) $production->quantity, 2) }}</td>
                                    <td class="forge-mono">{{ $production->unit }}</td>
                                    <td>{{ $production->notes ?: 'n/a' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-console.panel>

        <x-console.panel title="Incident coverage" subtitle="Check if each operational issue is backed by enough evidence">
            @if ($shift->incidents->isEmpty())
                <div class="forge-module-item">
                    <strong>No incidents reported</strong>
                    <p class="forge-module-item__detail">This shift currently has a clean operational record.</p>
                </div>
            @else
                <div class="forge-health-list">
                    @foreach ($shift->incidents as $incident)
                        <article class="forge-health-item">
                            <span class="material-symbols-outlined text-[1.15rem] {{ $incident->is_sensitive ? 'forge-accent-warning' : 'forge-accent-success' }}">
                                {{ $incident->is_sensitive ? 'warning' : 'check_circle' }}
                            </span>
                            <div class="flex flex-col gap-1">
                                <strong>{{ $incident->category }}</strong>
                                <span class="forge-health-item__detail">{{ $incident->description }}</span>
                            </div>
                            <x-console.status-pill
                                :tone="$shift->evidences->where('shift_incident_id', $incident->id)->isEmpty() ? 'warning' : 'success'"
                                :label="$shift->evidences->where('shift_incident_id', $incident->id)->isEmpty() ? 'needs evidence' : 'covered'"
                            />
                        </article>
                    @endforeach
                </div>
            @endif
        </x-console.panel>
    </section>

    <x-console.panel title="Evidence ledger" subtitle="Uploaded files linked to incidents or general shift support">
        @if ($shift->evidences->isEmpty())
            <div class="forge-module-item">
                <strong>No evidence uploaded</strong>
                <p class="forge-module-item__detail">Evidence is required to close gaps between incidents and validation.</p>
            </div>
        @else
            <div class="forge-table-wrap">
                <table class="forge-table">
                    <thead>
                        <tr>
                            <th>File</th>
                            <th>Incident</th>
                            <th>Type</th>
                            <th>Size</th>
                            <th>Stored path</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($shift->evidences as $evidence)
                            <tr>
                                <td>{{ $evidence->file_name }}</td>
                                <td class="forge-mono">{{ $evidence->incident?->category ?? 'general' }}</td>
                                <td class="forge-mono">{{ $evidence->mime_type }}</td>
                                <td class="forge-mono">{{ number_format($evidence->size_bytes / 1024, 1) }} KB</td>
                                <td class="forge-mono">{{ $evidence->stored_path }}</td>
                                <td>
                                    <div class="flex flex-col gap-2">
                                        <a href="{{ route('operations.shifts.evidence.download', [$shift, $evidence]) }}" class="forge-button">
                                            Download
                                        </a>
                                        @auth
                                            @if (auth()->user()->hasPermission('shift.capture.evidence'))
                                                <form method="POST" action="{{ route('operations.shifts.evidence.update', [$shift, $evidence]) }}" class="forge-inline-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <label class="forge-field">
                                                        <span class="forge-field__label">Relink</span>
                                                        <select name="shift_incident_id" class="forge-input">
                                                            <option value="">General shift evidence</option>
                                                            @foreach ($shift->incidents as $incident)
                                                                <option value="{{ $incident->id }}" @selected($evidence->shift_incident_id === $incident->id)>
                                                                    #{{ $incident->id }} · {{ $incident->category }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </label>
                                                    <button type="submit" class="forge-button forge-button--primary">Save</button>
                                                </form>
                                            @endif
                                        @endauth
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-console.panel>
@endsection
