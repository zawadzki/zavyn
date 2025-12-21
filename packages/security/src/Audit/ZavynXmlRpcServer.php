<?php
declare(strict_types=1);

namespace Zavyn\Security\Audit;

class ZavynXmlRpcServer extends \wp_xmlrpc_server
{
    /**
     * @param string $methodname
     * @param array<int,mixed> $args
     * @return mixed
     */
    public function call($methodname, $args): mixed
    {
        $methodName = is_string($methodname) ? $methodname : (string) $methodname;

        AuditLog::add(AuditLog::TYPE_XMLRPC_HIT, [
            'meta' => [
                'method' => $methodName,
            ],
        ]);

        return parent::call($methodname, $args);
    }
}
