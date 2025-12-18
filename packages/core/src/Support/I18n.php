<?php
declare(strict_types=1);

namespace Zavyn\Core\Support;

final class I18n
{
    public static function loadPluginTextdomain(string $domain, string $pluginFile): void
    {
        load_plugin_textdomain(
            $domain,
            false,
            dirname(plugin_basename($pluginFile)) . '/languages'
        );
    }

    public static function loadMuPluginTextdomain(string $domain, string $pluginDir): void
    {
        load_muplugin_textdomain(
            $domain,
            basename($pluginDir) . '/languages'
        );
    }
}
