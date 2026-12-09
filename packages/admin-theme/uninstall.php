<?php
/**
 * Runs when Zavyn Admin Theme is deleted from the Plugins screen (not on deactivation): removes its settings on every
 * site of a network. The logo and avatar images stay in the Media Library. Standalone: the plugin's classes are not loaded.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

if (is_multisite()) {
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $zavyn_site) {
        switch_to_blog((int) $zavyn_site);
        delete_option('zavyn_admin_theme');
        restore_current_blog();
    }
} else {
    delete_option('zavyn_admin_theme');
}
