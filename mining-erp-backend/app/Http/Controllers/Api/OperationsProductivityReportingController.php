<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Support\OperationsReportingAggregator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OperationsProductivityReportingController extends Controller
{
    public function __construct(
        private readonly OperationsReportingAggregator $aggregator,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $report = $this->aggregator->build([
            'status' => $request->string('status')->toString() ?: null,
            'front_id' => $request->string('front_id')->toString() ?: null,
            'date_from' => $request->date('date_from')?->toDateString(),
            'date_to' => $request->date('date_to')?->toDateString(),
            'only_evidence_gaps' => $request->boolean('only_evidence_gaps'),
        ]);

        return response()->json([
            'data' => [
                'filters' => $report['filters'],
                'summary' => [
                    'groups' => $report['productivity']->count(),
                    'entries' => (int) $report['productivity']->sum('entries'),
                    'total_quantity' => round((float) $report['productivity']->sum('total_quantity'), 2),
                ],
                'productivity' => $report['productivity']->all(),
            ],
        ]);
    }
}
