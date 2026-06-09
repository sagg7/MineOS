<?php

namespace Tests\Unit;

use App\Modules\Operations\Domain\ShiftReport;
use PHPUnit\Framework\TestCase;

final class ExampleTest extends TestCase
{
    public function test_shift_report_class_exists_in_domain_layer(): void
    {
        self::assertTrue(class_exists(ShiftReport::class));
    }
}
