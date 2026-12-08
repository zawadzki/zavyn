<?php
declare(strict_types=1);

namespace Zavyn\Tests\Debug;

use Zavyn\Core\Debug\Diagnostics;
use Zavyn\Security\Audit\AuditLog;
use Zavyn\Tests\TestCase;

/** What Security puts into the diagnostics bundle, after core's redaction. */
final class AuditForDiagnosticsTest extends TestCase
{
    public function testFailedLoginsKeepNoTypedUsernameAndNoIp(): void
    {
        $rows = [
            ['type' => AuditLog::TYPE_LOGIN_FAILED, 'user' => 'MySecretPassw0rd!', 'ip' => '198.51.100.4', 'meta' => []],
            ['type' => AuditLog::TYPE_LOGIN_FAILED, 'user' => 'owner@example.com', 'ip' => '2001:db8::2', 'meta' => []],
            ['type' => AuditLog::TYPE_LOGIN_OK, 'user' => 'admin', 'ip' => '198.51.100.5', 'meta' => []],
            ['type' => AuditLog::TYPE_BLOCKED, 'user' => '', 'ip' => '198.51.100.6', 'meta' => ['reason' => 'xmlrpc_auth_rate_limited', 'username' => 'hunter2']],
        ];

        $out = Diagnostics::redact(['audit' => AuditLog::forDiagnostics($rows)])['audit'];

        self::assertSame('[redacted]', $out[0]['user']);
        self::assertSame('[redacted]', $out[1]['user']);
        self::assertSame('admin', $out[2]['user'], 'a successful login names a real account');
        self::assertSame(['reason' => 'xmlrpc_auth_rate_limited', 'username' => '[redacted]'], $out[3]['meta']);
        self::assertSame(['[redacted]'], array_values(array_unique(array_column($out, 'ip'))));
        self::assertStringNotContainsString('MySecretPassw0rd', json_encode($out));
        self::assertStringNotContainsString('owner@example.com', json_encode($out));
    }
}
