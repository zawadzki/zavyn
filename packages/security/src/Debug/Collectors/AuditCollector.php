<?php
declare(strict_types=1);

namespace Zavyn\Security\Debug\Collectors;

use Zavyn\Security\Audit\AuditLog;
use Zavyn\Security\Package as SecurityPackage;

final class AuditCollector
{
    /** @return array<string,mixed> */
    public static function collect(): array
    {
        $opt = get_option(SecurityPackage::OPTION, SecurityPackage::DEFAULTS);
        $opt = is_array($opt) ? $opt : (array) SecurityPackage::DEFAULTS;

        $enabled = !empty($opt['audit_enabled']);
        $max     = AuditLog::clampMax((int) ($opt['audit_max'] ?? AuditLog::DEFAULT_MAX));

        return [
            'enabled' => $enabled,
            'max'     => $max,
            'events'  => AuditLog::recent($max),
        ];
    }
}
