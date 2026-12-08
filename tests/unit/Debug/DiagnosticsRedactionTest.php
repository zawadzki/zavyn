<?php
declare(strict_types=1);

namespace Zavyn\Tests\Debug;

use PHPUnit\Framework\Attributes\DataProvider;
use Zavyn\Core\Debug\Diagnostics;
use Zavyn\Core\Services\License;
use Zavyn\Tests\TestCase;

final class DiagnosticsRedactionTest extends TestCase
{
    private const R = Diagnostics::REDACTED;

    /** @return array<string,array{string}> */
    public static function secretKeys(): array
    {
        return array_map(static fn(string $k): array => [$k], array_combine($k = [
            'password', 'db_password', 'user_pass', 'pwd', 'api_key', 'license_key', 'key', 'key_hash', 'auth_salt',
            'secure_auth_key', 'nonce', 'access_token', 'client_secret', 'logged_in_cookie', 'ip', 'remote_addr', 'ip_address',
            'Smtp-Password', 'apiKey', 'dbPassword', 'clientIp', 'authToken',
        ], $k));
    }

    #[DataProvider('secretKeys')]
    public function testValuesUnderSecretKeyNamesAreRedacted(string $key): void
    {
        $out = Diagnostics::redact(['a' => [$key => 'value', 'nested' => [$key => ['deep' => 'x']]]]);

        self::assertSame(self::R, $out['a'][$key]);
        self::assertSame(self::R, $out['a']['nested'][$key]);
    }

    public function testOrdinaryDataIsKept(): void
    {
        $data = [
            'versions' => ['php' => '8.3.0', 'wordpress' => '7.2'],
            'flags'    => ['enabled' => ['pro_updates' => true, 'disable_email_login' => true, 'keyboard_shortcuts' => false]],
            'settings' => ['security' => ['merged' => ['headers' => 1, 'audit_max' => 50, 'svg_allowed_users' => [1, 2]]]],
            'kernel'   => ['statuses' => [['id' => 'security', 'state' => 'active', 'reason' => '']]],
            'author'   => 'Zawdam',
            'zip'      => 'yes',
            'count'    => 3,
            'on'       => true,
            'none'     => null,
        ];

        self::assertSame($data, Diagnostics::redact($data));
    }

    public function testTheStoredLicenceKeyIsRedactedWhereverItAppears(): void
    {
        $this->option(License::OPTION, 'live_k3y_FROM_STORE');

        $out = Diagnostics::redact(['events' => [['message' => 'activate live_k3y_FROM_STORE failed', 'context' => ['url' => 'https://store.test/?license=live_k3y_FROM_STORE']]]]);

        self::assertSame('activate [redacted] failed', $out['events'][0]['message']);
        self::assertSame('https://store.test/?license=[redacted]', $out['events'][0]['context']['url']);
    }

    public function testLicenceShapedStringsAreRedacted(): void
    {
        $out = Diagnostics::redact(['a' => 'key ABCD-1234-EFGH-5678 here', 'b' => 'md5 0123456789abcdef0123456789abcdef']);

        self::assertSame('key [redacted] here', $out['a']);
        self::assertSame('md5 [redacted]', $out['b']);
    }

    public function testBareIpAddressesAreRedactedUnderAnyKey(): void
    {
        $out = Diagnostics::redact(['audit' => [['who' => '203.0.113.9', 'from' => ' 2001:db8::1 ', 'uri' => '/wp-login.php', 'user' => 'admin']]]);

        self::assertSame(self::R, $out['audit'][0]['who']);
        self::assertSame(self::R, $out['audit'][0]['from']);
        self::assertSame('/wp-login.php', $out['audit'][0]['uri']);
        self::assertSame('admin', $out['audit'][0]['user']);
    }

    public function testWpConfigSaltsAreRedactedByValue(): void
    {
        if (!defined('NONCE_SALT')) {
            define('NONCE_SALT', 'selftest nonce salt !@#$%^&*()');
        }

        $out = Diagnostics::redact(['dump' => 'salt=' . NONCE_SALT . ';']);

        self::assertSame('salt=[redacted];', $out['dump']);
    }

    public function testAuditRowsLoseTheirIpAddress(): void
    {
        $row = ['seq' => 7, 'ts' => 1765000000, 'type' => 'login_failed', 'user' => 'admin', 'ip' => '198.51.100.4', 'uri' => '/wp-login.php', 'meta' => []];

        $out = Diagnostics::redact(['audit' => [$row]])['audit'][0];

        self::assertSame(self::R, $out['ip']);
        self::assertSame(['seq' => 7, 'ts' => 1765000000, 'type' => 'login_failed', 'user' => 'admin', 'uri' => '/wp-login.php', 'meta' => []], array_diff_key($out, ['ip' => 1]));
    }

    public function testObjectsAreWalkedToo(): void
    {
        $out = Diagnostics::redact(['m' => (object) ['name' => 'x', 'password' => 'p']]);

        self::assertSame(['name' => 'x', 'password' => self::R], $out['m']);
    }
}
