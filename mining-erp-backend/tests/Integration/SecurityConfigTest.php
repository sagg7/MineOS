<?php

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

final class SecurityConfigTest extends TestCase
{
    public function test_security_defaults_require_mfa_and_audit(): void
    {
        $config = require dirname(__DIR__, 2).'/config/security.php';

        self::assertTrue($config['require_mfa_for_admins']);
        self::assertTrue($config['audit_sensitive_actions']);
        self::assertSame(20, $config['max_upload_mb']);
    }
}
