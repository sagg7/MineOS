<?php

namespace Tests\Unit;

use App\Modules\Operations\Domain\ShiftReport;
use PHPUnit\Framework\TestCase;

final class ShiftReportTest extends TestCase
{
    public function test_shift_report_keeps_immutable_domain_data(): void
    {
        $report = new ShiftReport(
            id: 'shift-001',
            shiftCode: 'A',
            frontId: 'front-12',
            supervisorId: 'sup-8',
        );

        self::assertSame('shift-001', $report->id);
        self::assertSame('A', $report->shiftCode);
        self::assertSame('front-12', $report->frontId);
        self::assertSame('sup-8', $report->supervisorId);
    }
}
