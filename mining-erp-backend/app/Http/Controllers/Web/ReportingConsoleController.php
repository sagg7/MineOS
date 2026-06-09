<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Support\OperationsReportingAggregator;
use App\Shared\Support\Web\ForgeNavigation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportingConsoleController extends Controller
{
    public function __construct(
        private readonly OperationsReportingAggregator $aggregator,
    ) {}

    public function __invoke(Request $request): View|StreamedResponse|Response
    {
        $report = $this->aggregator->build($this->filters($request));

        if ($request->string('export')->toString() === 'csv') {
            return $this->streamCsv(
                $report['frontSummary']->all(),
                $report['trend']->all(),
                $report['productivity']->all(),
            );
        }

        if ($request->string('export')->toString() === 'pdf') {
            return $this->downloadPdf($report);
        }

        return view('reporting/executive/index', [
            'navigation' => ForgeNavigation::primary('reporting.executive.index'),
            'filters' => $report['filters'],
            'availableFronts' => Shift::query()->distinct()->orderBy('front_id')->pluck('front_id')->filter()->values(),
            'metrics' => [
                [
                    'title' => 'Total shifts',
                    'value' => (string) $report['metrics']['shifts'],
                    'suffix' => 'records',
                    'meta' => 'registered operational history',
                    'tone' => 'success',
                    'icon' => 'layers',
                ],
                [
                    'title' => 'Closure rate',
                    'value' => (string) $report['metrics']['closure_rate'],
                    'suffix' => '%',
                    'meta' => 'share of shifts already sealed',
                    'tone' => $report['metrics']['closure_rate'] >= 80 ? 'success' : 'warning',
                    'icon' => 'task_alt',
                ],
                [
                    'title' => 'Evidence gap',
                    'value' => (string) $report['metrics']['evidence_gap'],
                    'suffix' => 'attachments',
                    'meta' => 'missing support against current incidents',
                    'tone' => $report['metrics']['evidence_gap'] === 0 ? 'success' : 'warning',
                    'icon' => 'warning',
                ],
                [
                    'title' => 'Approved reviews',
                    'value' => (string) $report['metrics']['approved'],
                    'suffix' => 'reviews',
                    'meta' => 'persisted validation approvals',
                    'tone' => 'success',
                    'icon' => 'verified',
                ],
            ],
            'hero' => $report['hero'],
            'frontSummary' => $report['frontSummary'],
            'trend' => $report['trend'],
            'productivity' => $report['productivity'],
            'trendPeak' => $report['trendPeak'],
        ]);
    }

    /**
     * @param  list<array<string, int|string>>  $frontSummary
     * @param  list<array<string, int|string>>  $trend
     * @param  list<array<string, float|int|string|null>>  $productivity
     */
    private function streamCsv(array $frontSummary, array $trend, array $productivity): StreamedResponse
    {
        return response()->streamDownload(function () use ($frontSummary, $trend, $productivity): void {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['section', 'front_id', 'shifts', 'closed', 'open', 'productions', 'incidents', 'evidences', 'evidence_gap', 'approved', 'day', 'closures', 'metric_type', 'unit', 'entries', 'fronts', 'total_quantity', 'average_quantity', 'latest_entry_at']);

            foreach ($frontSummary as $row) {
                fputcsv($out, [
                    'front_summary',
                    $row['front_id'],
                    $row['shifts'],
                    $row['closed'],
                    $row['open'],
                    $row['productions'],
                    $row['incidents'],
                    $row['evidences'],
                    $row['evidence_gap'],
                    $row['approved'],
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                ]);
            }

            foreach ($trend as $row) {
                fputcsv($out, [
                    'trend',
                    null,
                    $row['shifts'],
                    null,
                    null,
                    $row['productions'],
                    $row['incidents'],
                    $row['evidences'],
                    null,
                    null,
                    $row['day'],
                    $row['closures'],
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                ]);
            }

            foreach ($productivity as $row) {
                fputcsv($out, [
                    'productivity',
                    null,
                    $row['shifts'],
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    $row['metric_type'],
                    $row['unit'],
                    $row['entries'],
                    $row['fronts'],
                    $row['total_quantity'],
                    $row['average_quantity'],
                    $row['latest_entry_at'],
                ]);
            }

            fclose($out);
        }, 'operations-reporting.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array{
     *     filters: array<string, bool|string|null>,
     *     metrics: array<string, int|float>,
     *     hero: array<string, mixed>,
     *     frontSummary: \Illuminate\Support\Collection<int, array<string, int|string>>,
     *     trend: \Illuminate\Support\Collection<int, array<string, int|string>>,
     *     productivity: \Illuminate\Support\Collection<int, array<string, float|int|string|null>>,
     *     trendPeak: int
     * }  $report
     */
    private function downloadPdf(array $report): Response
    {
        return Pdf::loadView('reporting/executive/pdf', [
            'generatedAt' => now(),
            'filters' => $report['filters'],
            'metrics' => $report['metrics'],
            'hero' => $report['hero'],
            'frontSummary' => $report['frontSummary'],
            'trend' => $report['trend'],
            'productivity' => $report['productivity'],
        ])->setPaper('a4', 'landscape')
            ->download('operations-reporting.pdf');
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
