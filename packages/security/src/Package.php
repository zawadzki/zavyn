<?php
declare(strict_types=1);

namespace Zavyn\Security;

final class Package
{
    public const TD          = 'zavyn-security';

    public const OPTION      = 'zavyn_security';
    public const GROUP_SLUG  = 'zavyn_security';
    public const PAGE_SLUG   = 'zavyn';
    public const SECTION_ID  = 'zavyn_security_section';

    public const DEFAULTS = [
        'svg_uploads'         => 0,
        'svg_allowed_users'   => [],
        'disable_xmlrpc'      => 1,
        'disable_email_login' => 1,
        'login_throttle'      => 1,
        'headers'             => 1,
        'csp_report'          => 1,
        'user_enumeration'    => 1,
    ];
}
