<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Support\OperationsReportingAggregator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OperationsReportingController extends Controller
{
    public function __construct(
        private readonly OperationsReportingAggregator $aggregator,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $report = $this->aggregator->build($this->filters($request));

        return response()->json([
            'data' => [
                'filters' => $report['filters'],
                'metrics' => $report['metrics'],
                'fronts' => $report['frontSummary']->all(),
                'trend' => $report['trend']->map(fn (array $row): array => [
                    'date' => $row['date'],
                    'shifts' => $row['shifts'],
                    'closed' => $row['closed'],
                    'productions' => $row['productions'],
                    'incidents' => $row['incidents'],
                    'evidences' => $row['evidences'],
                ])->all(),
            ],
        ]);
    }

    /**
     * @return array{
     *     status: string|null,
     *     front_id: string|null,
     *     date_from: string|null,
     *     date_to: string|null,
     *     only_evidence_gaps: bool
     * }
     */
    private function filters(Request $request): array
    {
        return [
            'status' => $request->string('status')->toString() ?: null,
            'front_id' => $request->string('front_id')->toString() ?: null,
            'date_from' => $request->date('date_from')?->toDateString(),
            'date_to' => $request->date('date_to')?->toDateString(),
            'only_evidence_gaps' => $request->boolean('only_evidence_gaps'),
        ];
    }
}
