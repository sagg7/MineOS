<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Models\ShiftCrew;
use App\Modules\Operations\Models\ShiftFront;
use App\Modules\Operations\Models\ShiftIncidentCategory;
use Illuminate\Http\JsonResponse;

final class ShiftCatalogController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => [
                'fronts' => ShiftFront::query()->orderBy('label')->get(['code', 'label']),
                'crews' => ShiftCrew::query()->orderBy('label')->get(['code', 'label']),
                'incident_categories' => ShiftIncidentCategory::query()
                    ->orderBy('label')
                    ->get(['code', 'label', 'is_sensitive_default']),
            ],
        ]);
    }
}
