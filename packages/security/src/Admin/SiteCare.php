<?php
declare(strict_types=1);

namespace Zavyn\Security\Admin;

use Zavyn\Security\Admin\Settings\SecurityOptions;
use Zavyn\Security\Admin\Settings\SecurityProvider;
use Zavyn\Security\Audit\AuditLog;
use Zavyn\Security\Package as SecurityPackage;

/** Security's rows in core's site-care dashboard widget (Zavyn\Core\Admin\SiteCareWidget). Read-only. */
final class SiteCare
{
    /**
     * The recommended hardening (toggles on by default) with the settings-screen label and whether it is on now.
     *
     * @param list<array{label:string, on:bool}> $rows
     * @return list<array{label:string, on:bool}>
     */
    public static function hardening(array $rows): array
    {
        foreach (SecurityProvider::fields() as $field) {
            $default = SecurityPackage::DEFAULTS[$field->id] ?? null;
            if ($field->type === 'toggle' && ($default === 1 || $default === true)) {
                $rows[] = ['label' => html_entity_decode($field->label, ENT_QUOTES), 'on' => SecurityOptions::enabled($field->id)];
            }
        }
        return $rows;
    }

    /**
     * The last five audit events as time, event name and user.
     *
     * @param list<array{time:int, label:string, user:string}> $events
     * @return list<array{time:int, label:string, user:string}>
     */
    public static function events(array $events): array
    {
        foreach (AuditLog::recent(5) as $e) {
            $events[] = ['time' => (int) ($e['ts'] ?? 0), 'label' => AuditPage::label((string) ($e['type'] ?? '')), 'user' => (string) ($e['user'] ?? '')];
        }
        return $events;
    }
}
