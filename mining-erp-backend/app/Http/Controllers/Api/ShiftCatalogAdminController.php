<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use App\Modules\Operations\Models\ShiftIncident;
use App\Modules\Operations\Models\ShiftIncidentCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;

final class ShiftCatalogAdminController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => [
                'fronts' => ShiftFront::query()
                    ->orderBy('label')
                    ->get(['id', 'code', 'label', 'created_at', 'updated_at']),
                'crews' => ShiftCrew::query()
                    ->orderBy('label')
                    ->get(['id', 'code', 'label', 'created_at', 'updated_at']),
                'incident_categories' => ShiftIncidentCategory::query()
                    ->orderBy('label')
                    ->get(['id', 'code', 'label', 'is_sensitive_default', 'created_at', 'updated_at']),
            ],
        ]);
    }

    public function storeFront(Request $request): JsonResponse
    {
        $front = ShiftFront::query()->create($this->validateSimpleCatalog($request, 'shift_fronts'));

        return response()->json(['data' => $front], 201);
    }

    public function updateFront(Request $request, ShiftFront $front): JsonResponse
    {
        $front->update($this->validateSimpleCatalog($request, 'shift_fronts', $front->id));

        return response()->json(['data' => $front->refresh()]);
    }

    public function destroyFront(ShiftFront $front): JsonResponse
    {
        if (Shift::query()->where('front_id', $front->code)->exists()) {
            return $this->catalogInUseResponse(Lang::get('api.catalog.front_in_use'));
        }

        $front->delete();

        return response()->json(status: 204);
    }

    public function storeCrew(Request $request): JsonResponse
    {
        $crew = ShiftCrew::query()->create($this->validateSimpleCatalog($request, 'shift_crews'));

        return response()->json(['data' => $crew], 201);
    }

    public function updateCrew(Request $request, ShiftCrew $crew): JsonResponse
    {
        $crew->update($this->validateSimpleCatalog($request, 'shift_crews', $crew->id));

        return response()->json(['data' => $crew->refresh()]);
    }

    public function destroyCrew(ShiftCrew $crew): JsonResponse
    {
        if (Shift::query()->where('crew_name', $crew->code)->exists()) {
            return $this->catalogInUseResponse(Lang::get('api.catalog.crew_in_use'));
        }

        $crew->delete();

        return response()->json(status: 204);
    }

    public function storeIncidentCategory(Request $request): JsonResponse
    {
        $category = ShiftIncidentCategory::query()->create(
            $this->validateIncidentCategory($request),
        );

        return response()->json(['data' => $category], 201);
    }

    public function updateIncidentCategory(Request $request, ShiftIncidentCategory $incidentCategory): JsonResponse
    {
        $incidentCategory->update(
            $this->validateIncidentCategory($request, $incidentCategory->id),
        );

        return response()->json(['data' => $incidentCategory->refresh()]);
    }

    public function destroyIncidentCategory(ShiftIncidentCategory $incidentCategory): JsonResponse
    {
        if (ShiftIncident::query()->where('category', $incidentCategory->code)->exists()) {
            return $this->catalogInUseResponse(Lang::get('api.catalog.incident_category_in_use'));
        }

        $incidentCategory->delete();

        return response()->json(status: 204);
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
        ], [
            'code.regex' => Lang::get('validation.code_format'),
        ], [
            'code' => Lang::get('validation.attributes.code'),
            'label' => Lang::get('validation.attributes.label'),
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
        ], [
            'code.regex' => Lang::get('validation.code_format'),
        ], [
            'code' => Lang::get('validation.attributes.code'),
            'label' => Lang::get('validation.attributes.label'),
            'is_sensitive_default' => Lang::get('validation.attributes.is_sensitive_default'),
        ]);
    }

    private function catalogInUseResponse(string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
        ], 422);
    }
}
