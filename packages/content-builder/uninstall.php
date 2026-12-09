<?php
/**
 * Runs when Zavyn Content Builder is deleted from the Plugins screen (not on deactivation): removes its settings on
 * every site of a network. Pages and the blocks saved in them are content and stay. Standalone: the plugin's classes are not loaded.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

if (is_multisite()) {
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $zavyn_site) {
        switch_to_blog((int) $zavyn_site);
        delete_option('zavyn_content_builder');
        restore_current_blog();
    }
} else {
    delete_option('zavyn_content_builder');
}
