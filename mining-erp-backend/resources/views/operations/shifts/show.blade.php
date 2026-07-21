@extends('layouts.forge', [
    'pageTitle' => config('app.name', 'Mining ERP') . ' | Shift ' . $shift->shift_code,
    'navigation' => $navigation,
    'searchValue' => $shift->shift_code . ', ' . $shift->front_id . ', ' . $shift->supervisor_name,
])

@section('content')
    <section class="forge-header">
        <div class="flex flex-col gap-3">
            <span class="forge-eyebrow">Detalle de turno</span>
            <h1 class="forge-title">{{ $shift->shift_code }} / {{ $shift->front_id }}</h1>
            <p class="forge-subtitle">
                Vista de contexto completo para revisar el turno sin depender del API raw:
                supervisor, cuadrilla, incidencias, evidencias, producción y decisión de validación.
            </p>
        </div>

        <div class="forge-button-row">
            <a href="{{ route('operations.shifts.index') }}" class="forge-button">
                <span class="material-symbols-outlined text-[1rem]">arrow_back</span>
                Volver a bitacora
            </a>
            <a href="{{ route('operations.validation.index') }}" class="forge-button forge-button--primary">
                <span class="material-symbols-outlined text-[1rem]">analytics</span>
                Abrir validacion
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
        <x-console.panel title="Resumen de turno" subtitle="Atributos operativos y estado de validacion">
            <div class="forge-detail-grid">
                <div class="forge-module-item">
                    <strong>Supervisor</strong>
                    <p class="forge-module-item__detail">{{ $shift->supervisor_name }}</p>
                </div>
                <div class="forge-module-item">
                    <strong>Cuadrilla</strong>
                    <p class="forge-module-item__detail forge-mono">{{ $shift->crew_name }}</p>
                </div>
                <div class="forge-module-item">
                    <strong>Estado</strong>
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
                    <strong>Notas del turno</strong>
                    <p class="forge-module-item__detail">{{ $shift->notes }}</p>
                </div>
            @endif
        </x-console.panel>

        <x-console.panel title="Revision de validacion" subtitle="Revision actual y accion directa cuando el usuario tiene permiso">
            <div class="forge-health-list">
                <article class="forge-health-item">
                    <span class="material-symbols-outlined text-[1.15rem] {{ $shift->validation?->decision === 'approved' ? 'forge-accent-success' : 'forge-accent-warning' }}">
                        {{ $shift->validation?->decision === 'approved' ? 'verified' : 'pending_actions' }}
                    </span>
                    <div class="flex flex-col gap-1">
                        <strong>{{ ['pending' => 'pendiente', 'approved' => 'aprobado', 'rework' => 'retrabajo'][$shift->validation?->decision ?? 'pending'] ?? 'pendiente' }}</strong>
                        <span class="forge-health-item__detail forge-mono">
                            {{ $shift->validation?->reviewer?->name ?? 'Sin revisor todavia' }}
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
                                        {{ ['pending' => 'pendiente', 'approved' => 'aprobado', 'rework' => 'retrabajo'][$decision] }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="forge-field">
                            <span class="forge-field__label">Notas</span>
                            <textarea name="notes" rows="4" class="forge-input">{{ $shift->validation?->notes }}</textarea>
                        </label>

                        <div class="forge-button-row">
                            <button type="submit" class="forge-button forge-button--primary">
                                <span class="material-symbols-outlined text-[1rem]">save</span>
                                Guardar revision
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
                <x-console.panel title="Registrar produccion" subtitle="Captura web basica para operadores y supervisores">
                    <form method="POST" action="{{ route('operations.shifts.production.store', $shift) }}" class="forge-form">
                        @csrf
                        <label class="forge-field">
                            <span class="forge-field__label">Tipo de metrica</span>
                            <select name="metric_type" class="forge-input" required>
                                @foreach (['volume' => 'Volumen', 'advance' => 'Avance', 'equipment_hours' => 'Horas de equipo'] as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="forge-field">
                            <span class="forge-field__label">Cantidad</span>
                            <input type="number" step="0.01" min="0.01" name="quantity" class="forge-input" required>
                        </label>
                        <label class="forge-field">
                            <span class="forge-field__label">Unidad</span>
                            <select name="unit" class="forge-input" required>
                                <option value="m3">m3</option>
                                <option value="meters">metros</option>
                                <option value="hours">horas</option>
                            </select>
                        </label>
                        <label class="forge-field">
                            <span class="forge-field__label">Notas</span>
                            <textarea name="notes" rows="3" class="forge-input"></textarea>
                        </label>
                        <div class="forge-button-row">
                            <button type="submit" class="forge-button forge-button--primary">Guardar produccion</button>
                        </div>
                    </form>
                </x-console.panel>
            @endif

            @if (auth()->user()->hasPermission('shift.capture.incident'))
                <x-console.panel title="Registrar incidencia" subtitle="Captura rapida de eventos operativos sin salir del turno">
                    <form method="POST" action="{{ route('operations.shifts.incident.store', $shift) }}" class="forge-form">
                        @csrf
                        <label class="forge-field">
                            <span class="forge-field__label">Categoria</span>
                            <select name="category" class="forge-input" required>
                                <option value="safety">Seguridad</option>
                                <option value="operations">Operaciones</option>
                                <option value="maintenance">Mantenimiento</option>
                            </select>
                        </label>
                        <label class="forge-field">
                            <span class="forge-field__label">Descripcion</span>
                            <textarea name="description" rows="4" class="forge-input" required></textarea>
                        </label>
                        <label class="forge-field">
                            <span class="forge-field__label">Sensible</span>
                            <select name="is_sensitive" class="forge-input">
                                <option value="0">No</option>
                                <option value="1">Si</option>
                            </select>
                        </label>
                        <div class="forge-button-row">
                            <button type="submit" class="forge-button forge-button--primary">Guardar incidencia</button>
                        </div>
                    </form>
                </x-console.panel>
            @endif
        </section>

        @if (auth()->user()->hasPermission('shift.capture.evidence'))
            <x-console.panel title="Subir evidencia" subtitle="Adjunta un archivo al turno o a una incidencia especifica">
                <form method="POST" action="{{ route('operations.shifts.evidence.store', $shift) }}" enctype="multipart/form-data" class="forge-form">
                    @csrf
                    <label class="forge-field">
                        <span class="forge-field__label">Archivo</span>
                        <input type="file" name="file" class="forge-input" required>
                    </label>
                    <label class="forge-field">
                        <span class="forge-field__label">Incident</span>
                        <select name="shift_incident_id" class="forge-input">
                            <option value="">Evidencia general del turno</option>
                            @foreach ($shift->incidents as $incident)
                                <option value="{{ $incident->id }}">#{{ $incident->id }} · {{ $incident->category }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="forge-button-row">
                        <button type="submit" class="forge-button forge-button--primary">Subir evidencia</button>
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
                                <th>Metrica</th>
                                <th>Cantidad</th>
                                <th>Unidad</th>
                                <th>Notas</th>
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

    <x-console.panel title="Bitacora de evidencias" subtitle="Archivos ligados a incidencias o al soporte general del turno">
        @if ($shift->evidences->isEmpty())
            <div class="forge-module-item">
                <strong>No hay evidencia cargada</strong>
                <p class="forge-module-item__detail">La evidencia ayuda a cerrar brechas entre incidencias y validacion.</p>
            </div>
        @else
            <div class="forge-table-wrap">
                <table class="forge-table">
                    <thead>
                        <tr>
                            <th>Archivo</th>
                            <th>Incidencia</th>
                            <th>Tipo</th>
                            <th>Tamano</th>
                            <th>Ruta almacenada</th>
                            <th>Acciones</th>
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
                                            Descargar
                                        </a>
                                        @auth
                                            @if (auth()->user()->hasPermission('shift.capture.evidence'))
                                                <form method="POST" action="{{ route('operations.shifts.evidence.update', [$shift, $evidence]) }}" class="forge-inline-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <label class="forge-field">
                                                        <span class="forge-field__label">Relink</span>
                                                        <select name="shift_incident_id" class="forge-input">
                                                            <option value="">Evidencia general del turno</option>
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
