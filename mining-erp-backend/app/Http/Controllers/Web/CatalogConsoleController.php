<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use App\Modules\Operations\Models\ShiftIncident;
use App\Modules\Operations\Models\ShiftIncidentCategory;
use App\Shared\Support\Web\ForgeNavigation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class CatalogConsoleController extends Controller
{
    public function __invoke(): View
    {
        $fronts = ShiftFront::query()
            ->orderBy('label')
            ->get()
            ->map(fn (ShiftFront $front): array => [
                'code' => $front->code,
                'label' => $front->label,
                'usage' => Shift::query()->where('front_id', $front->code)->count(),
            ]);

        $crews = ShiftCrew::query()
            ->orderBy('label')
            ->get()
            ->map(fn (ShiftCrew $crew): array => [
                'code' => $crew->code,
                'label' => $crew->label,
                'usage' => Shift::query()->where('crew_name', $crew->code)->count(),
            ]);

        $categories = ShiftIncidentCategory::query()
            ->orderBy('label')
            ->get()
            ->map(fn (ShiftIncidentCategory $category): array => [
                'code' => $category->code,
                'label' => $category->label,
                'is_sensitive_default' => $category->is_sensitive_default,
                'usage' => ShiftIncident::query()->where('category', $category->code)->count(),
            ]);

        return view('operations/catalogs/index', [
            'navigation' => ForgeNavigation::primary('operations.catalogs.index'),
            'metrics' => [
                [
                    'title' => 'Fronts',
                    'value' => (string) $fronts->count(),
                    'suffix' => 'catalog',
                    'meta' => 'available operational fronts',
                    'tone' => 'success',
                    'icon' => 'alt_route',
                ],
                [
                    'title' => 'Crews',
                    'value' => (string) $crews->count(),
                    'suffix' => 'catalog',
                    'meta' => 'crews selectable in shift creation',
                    'tone' => 'success',
                    'icon' => 'groups',
                ],
                [
                    'title' => 'Incident categories',
                    'value' => (string) $categories->count(),
                    'suffix' => 'codes',
                    'meta' => 'taxonomy used by operators in the field',
                    'tone' => 'warning',
                    'icon' => 'category',
                ],
                [
                    'title' => 'Sensitive defaults',
                    'value' => (string) $categories->where('is_sensitive_default', true)->count(),
                    'suffix' => 'flags',
                    'meta' => 'categories that default to sensitive',
                    'tone' => 'warning',
                    'icon' => 'warning',
                ],
            ],
            'fronts' => $fronts,
            'crews' => $crews,
            'categories' => $categories,
            'canManageCatalogs' => auth()->user()?->hasPermission('operations.catalogs.manage') ?? false,
        ]);
    }

    public function storeFront(Request $request): RedirectResponse
    {
        $this->authorizeCatalogManagement($request);

        ShiftFront::query()->create($this->validateSimpleCatalog($request, 'shift_fronts'));

        return back()->with('status', 'Operational front created.');
    }

    public function updateFront(Request $request, ShiftFront $front): RedirectResponse
    {
        $this->authorizeCatalogManagement($request);

        $front->update($this->validateSimpleCatalog($request, 'shift_fronts', $front->id));

        return back()->with('status', 'Operational front updated.');
    }

    public function destroyFront(Request $request, ShiftFront $front): RedirectResponse
    {
        $this->authorizeCatalogManagement($request);

        if (Shift::query()->where('front_id', $front->code)->exists()) {
            return back()->withErrors(['catalog' => 'El frente ya tiene turnos asociados.']);
        }

        $front->delete();

        return back()->with('status', 'Operational front deleted.');
    }

    public function storeCrew(Request $request): RedirectResponse
    {
        $this->authorizeCatalogManagement($request);

        ShiftCrew::query()->create($this->validateSimpleCatalog($request, 'shift_crews'));

        return back()->with('status', 'Crew created.');
    }

    public function updateCrew(Request $request, ShiftCrew $crew): RedirectResponse
    {
        $this->authorizeCatalogManagement($request);

        $crew->update($this->validateSimpleCatalog($request, 'shift_crews', $crew->id));

        return back()->with('status', 'Crew updated.');
    }

    public function destroyCrew(Request $request, ShiftCrew $crew): RedirectResponse
    {
        $this->authorizeCatalogManagement($request);

        if (Shift::query()->where('crew_name', $crew->code)->exists()) {
            return back()->withErrors(['catalog' => 'La cuadrilla ya tiene turnos asociados.']);
        }

        $crew->delete();

        return back()->with('status', 'Crew deleted.');
    }

    public function storeIncidentCategory(Request $request): RedirectResponse
    {
        $this->authorizeCatalogManagement($request);

        ShiftIncidentCategory::query()->create($this->validateIncidentCategory($request));

        return back()->with('status', 'Incident category created.');
    }

    public function updateIncidentCategory(Request $request, ShiftIncidentCategory $incidentCategory): RedirectResponse
    {
        $this->authorizeCatalogManagement($request);

        $incidentCategory->update($this->validateIncidentCategory($request, $incidentCategory->id));

        return back()->with('status', 'Incident category updated.');
    }

    public function destroyIncidentCategory(Request $request, ShiftIncidentCategory $incidentCategory): RedirectResponse
    {
        $this->authorizeCatalogManagement($request);

        if (ShiftIncident::query()->where('category', $incidentCategory->code)->exists()) {
            return back()->withErrors(['catalog' => 'La categoria ya tiene incidencias asociadas.']);
        }

        $incidentCategory->delete();

        return back()->with('status', 'Incident category deleted.');
    }

    private function authorizeCatalogManagement(Request $request): void
    {
        abort_if(! $request->user()?->hasPermission('operations.catalogs.manage'), 403);
    }

    /**
     * @return array{code: string, label: string}
     */
    private function validateSimpleCatalog(Request $request, string $table, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:60',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique($table, 'code')->ignore($ignoreId),
            ],
            'label' => ['required', 'string', 'max:255'],
        ]);
    }

    /**
     * @return array{code: string, label: string, is_sensitive_default: bool}
     */
    private function validateIncidentCategory(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:60',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('shift_incident_categories', 'code')->ignore($ignoreId),
            ],
            'label' => ['required', 'string', 'max:255'],
            'is_sensitive_default' => ['required', 'boolean'],
        ]);
    }
}
