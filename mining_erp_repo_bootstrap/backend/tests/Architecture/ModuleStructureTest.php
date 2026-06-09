<?php

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class ModuleStructureTest extends TestCase
{
    public function test_operations_module_domain_exists(): void
    {
        self::assertFileExists(
            dirname(__DIR__, 2).'/app/Modules/Operations/Domain/ShiftReport.php',
        );
    }
}
