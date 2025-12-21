<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Kernel;

use Zavyn\Core\Admin\Settings\Contracts\SettingsProvider;
use Zavyn\Core\Admin\Settings\Schema\DTO\Tab;

final class SettingsManager
{
    /** @return list<class-string<SettingsProvider>> */
    public static function providers(): array
    {
        $r = new ProvidersRegistry();
        do_action('zavyn/settings/register_providers', $r);
        return $r->providers();
    }

    /**
     * Aggregate tabs from all providers.
     *
     * @return list<Tab>
     */
    public static function tabs(): array
    {
        $tabs = [];

        foreach (self::providers() as $p) {
            foreach ($p::tabs() as $t) {
                // Only accept correct objects
                if ($t instanceof Tab) {
                    $tabs[] = $t;
                }
            }
        }

        usort($tabs, static function (Tab $a, Tab $b): int {
            return ($a->priority <=> $b->priority) ?: strcmp($a->id, $b->id);
        });

        // De-dupe by id
        $seen = [];
        $out  = [];
        foreach ($tabs as $t) {
            if (isset($seen[$t->id])) {
                continue;
            }
            $seen[$t->id] = true;
            $out[] = $t;
        }

        return $out;
    }

    /** @return ?class-string<SettingsProvider> */
    public static function providerForTab(string $tabId): ?string
    {
        $tabId = trim($tabId);
        if ($tabId === '') return null;

        foreach (self::providers() as $p) {
            foreach ($p::tabs() as $t) {
                if ($t instanceof Tab && $t->id === $tabId) {
                    return $p;
                }
            }
        }
        return null;
    }
}
