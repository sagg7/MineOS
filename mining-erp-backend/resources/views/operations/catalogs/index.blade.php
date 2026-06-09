@extends('layouts.forge', [
    'pageTitle' => config('app.name', 'Mining ERP') . ' | Catalogs',
    'navigation' => $navigation,
])

@section('content')
    <section class="forge-header">
        <div class="flex flex-col gap-3">
            <span class="forge-eyebrow">Operational catalogs</span>
            <h1 class="forge-title">Catalog command board</h1>
            <p class="forge-subtitle">
                Referencia maestra para frentes, cuadrillas y categorias de incidencia usadas por web, API y mobile.
            </p>
        </div>

        <div class="forge-button-row">
            <x-console.status-pill
                :tone="$canManageCatalogs ? 'success' : 'warning'"
                :icon="$canManageCatalogs ? 'edit' : 'lock'"
                :label="$canManageCatalogs ? 'editable' : 'read only'"
            />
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
        <x-console.panel title="Front catalog" subtitle="Operational fronts used in shift capture">
            @if ($canManageCatalogs)
                <form method="POST" action="{{ route('operations.catalogs.fronts.store') }}" class="forge-form">
                    @csrf
                    <label class="forge-field">
                        <span class="forge-field__label">Code</span>
                        <input name="code" class="forge-input" placeholder="FR-04" required>
                    </label>
                    <label class="forge-field">
                        <span class="forge-field__label">Label</span>
                        <input name="label" class="forge-input" placeholder="Frente Central" required>
                    </label>
                    <div class="forge-button-row">
                        <button type="submit" class="forge-button forge-button--primary">Create front</button>
                    </div>
                </form>
            @endif

            <div class="forge-table-wrap">
                <table class="forge-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Label</th>
                            <th>Shift usage</th>
                            @if ($canManageCatalogs)
                                <th>Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($fronts as $front)
                            <tr>
                                @if ($canManageCatalogs)
                                    <form id="front-update-{{ $front['code'] }}" method="POST" action="{{ route('operations.catalogs.fronts.update', $front['code']) }}">
                                        @csrf
                                        @method('PUT')
                                    </form>
                                @endif
                                <td>
                                    @if ($canManageCatalogs)
                                        <input form="front-update-{{ $front['code'] }}" name="code" class="forge-input forge-mono" value="{{ $front['code'] }}" required>
                                    @else
                                        <span class="forge-mono">{{ $front['code'] }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($canManageCatalogs)
                                        <input form="front-update-{{ $front['code'] }}" name="label" class="forge-input" value="{{ $front['label'] }}" required>
                                    @else
                                        {{ $front['label'] }}
                                    @endif
                                </td>
                                <td class="forge-mono">{{ $front['usage'] }}</td>
                                @if ($canManageCatalogs)
                                    <td>
                                        <div class="forge-button-row">
                                            <button form="front-update-{{ $front['code'] }}" type="submit" class="forge-button">Save</button>
                                            <form method="POST" action="{{ route('operations.catalogs.fronts.destroy', $front['code']) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="forge-button">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManageCatalogs ? 4 : 3 }}">No fronts registered yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-console.panel>

        <x-console.panel title="Crew catalog" subtitle="Crews selectable from the shift creation flow">
            @if ($canManageCatalogs)
                <form method="POST" action="{{ route('operations.catalogs.crews.store') }}" class="forge-form">
                    @csrf
                    <label class="forge-field">
                        <span class="forge-field__label">Code</span>
                        <input name="code" class="forge-input" placeholder="CREW-CENTRO" required>
                    </label>
                    <label class="forge-field">
                        <span class="forge-field__label">Label</span>
                        <input name="label" class="forge-input" placeholder="Cuadrilla Centro" required>
                    </label>
                    <div class="forge-button-row">
                        <button type="submit" class="forge-button forge-button--primary">Create crew</button>
                    </div>
                </form>
            @endif

            <div class="forge-table-wrap">
                <table class="forge-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Label</th>
                            <th>Shift usage</th>
                            @if ($canManageCatalogs)
                                <th>Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($crews as $crew)
                            <tr>
                                @if ($canManageCatalogs)
                                    <form id="crew-update-{{ $crew['code'] }}" method="POST" action="{{ route('operations.catalogs.crews.update', $crew['code']) }}">
                                        @csrf
                                        @method('PUT')
                                    </form>
                                @endif
                                <td>
                                    @if ($canManageCatalogs)
                                        <input form="crew-update-{{ $crew['code'] }}" name="code" class="forge-input forge-mono" value="{{ $crew['code'] }}" required>
                                    @else
                                        <span class="forge-mono">{{ $crew['code'] }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($canManageCatalogs)
                                        <input form="crew-update-{{ $crew['code'] }}" name="label" class="forge-input" value="{{ $crew['label'] }}" required>
                                    @else
                                        {{ $crew['label'] }}
                                    @endif
                                </td>
                                <td class="forge-mono">{{ $crew['usage'] }}</td>
                                @if ($canManageCatalogs)
                                    <td>
                                        <div class="forge-button-row">
                                            <button form="crew-update-{{ $crew['code'] }}" type="submit" class="forge-button">Save</button>
                                            <form method="POST" action="{{ route('operations.catalogs.crews.destroy', $crew['code']) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="forge-button">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManageCatalogs ? 4 : 3 }}">No crews registered yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-console.panel>
    </section>

    <x-console.panel title="Incident taxonomy" subtitle="Categories that shape incident capture and sensitivity defaults">
        @if ($canManageCatalogs)
            <form method="POST" action="{{ route('operations.catalogs.incident-categories.store') }}" class="forge-form">
                @csrf
                <label class="forge-field">
                    <span class="forge-field__label">Code</span>
                    <input name="code" class="forge-input" placeholder="environment" required>
                </label>
                <label class="forge-field">
                    <span class="forge-field__label">Label</span>
                    <input name="label" class="forge-input" placeholder="Ambiental" required>
                </label>
                <label class="forge-field">
                    <span class="forge-field__label">Default sensitivity</span>
                    <select name="is_sensitive_default" class="forge-input" required>
                        <option value="0">Standard</option>
                        <option value="1">Sensitive</option>
                    </select>
                </label>
                <div class="forge-button-row">
                    <button type="submit" class="forge-button forge-button--primary">Create category</button>
                </div>
            </form>
        @endif

        <div class="forge-table-wrap">
            <table class="forge-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Label</th>
                        <th>Default sensitivity</th>
                        <th>Usage</th>
                        @if ($canManageCatalogs)
                            <th>Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            @if ($canManageCatalogs)
                                <form id="category-update-{{ $category['code'] }}" method="POST" action="{{ route('operations.catalogs.incident-categories.update', $category['code']) }}">
                                    @csrf
                                    @method('PUT')
                                </form>
                            @endif
                            <td>
                                @if ($canManageCatalogs)
                                    <input form="category-update-{{ $category['code'] }}" name="code" class="forge-input forge-mono" value="{{ $category['code'] }}" required>
                                @else
                                    <span class="forge-mono">{{ $category['code'] }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($canManageCatalogs)
                                    <input form="category-update-{{ $category['code'] }}" name="label" class="forge-input" value="{{ $category['label'] }}" required>
                                @else
                                    {{ $category['label'] }}
                                @endif
                            </td>
                            <td>
                                @if ($canManageCatalogs)
                                    <select form="category-update-{{ $category['code'] }}" name="is_sensitive_default" class="forge-input" required>
                                        <option value="0" @selected(! $category['is_sensitive_default'])>Standard</option>
                                        <option value="1" @selected($category['is_sensitive_default'])>Sensitive</option>
                                    </select>
                                @else
                                    <x-console.status-pill
                                        :tone="$category['is_sensitive_default'] ? 'warning' : 'success'"
                                        :label="$category['is_sensitive_default'] ? 'sensitive' : 'standard'"
                                    />
                                @endif
                            </td>
                            <td class="forge-mono">{{ $category['usage'] }}</td>
                            @if ($canManageCatalogs)
                                <td>
                                    <div class="forge-button-row">
                                        <button form="category-update-{{ $category['code'] }}" type="submit" class="forge-button">Save</button>
                                        <form method="POST" action="{{ route('operations.catalogs.incident-categories.destroy', $category['code']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="forge-button">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManageCatalogs ? 5 : 4 }}">No incident categories registered yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-console.panel>
@endsection
