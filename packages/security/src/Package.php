<?php
declare(strict_types=1);

namespace Zavyn\Security;

final class Package
{
    public const KEY               = 'security';
    public const ID                = 'security';
    public const TD                = 'zavyn-security';
    public const OPTION            = 'zavyn_security';
    public const AUDIT_OPTION      = 'zavyn_security_audit'; // prefix: _seq counter and _ev_{slot} rows
    public const GROUP_SLUG        = 'zavyn_security';
    public const PAGE_SLUG         = 'zavyn';
    public const SECTION_ID        = 'zavyn_security_section';
    private const FALLBACK_VERSION = '1.0.0-rc.3';

    public const DEFAULTS = [
        'svg_uploads'            => 0,
        'svg_allowed_users'      => [],
        'xmlrpc_harden'          => 1,
        'xmlrpc_block_pingbacks' => 1,
        'xmlrpc_limited_mode'    => 0,
        'disable_email_login'    => 1,
        'login_throttle'         => 1,
        'headers'                => 1,
        'csp_report'             => 1,
        'user_enumeration'       => 1,
        'audit_enabled'          => true,
        'audit_max'              => 50,
    ];

    public static function dir(): string
    {
        if (defined('ZAVYN_SECURITY_DIR')) {
            return (string) ZAVYN_SECURITY_DIR;
        }
        return dirname(__DIR__);
    }

    public static function url(): string
    {
        if (defined('ZAVYN_SECURITY_URL')) {
            return rtrim((string) ZAVYN_SECURITY_URL, '/');
        }
        return '';
    }

    public static function file(): string
    {
        if (defined('ZAVYN_SECURITY_FILE')) {
            return (string) ZAVYN_SECURITY_FILE;
        }
        return '';
    }

    public static function version(): string
    {
        if (defined('ZAVYN_SECURITY_VERSION')) {
            return (string) ZAVYN_SECURITY_VERSION;
        }
        return self::FALLBACK_VERSION;
    }
}
