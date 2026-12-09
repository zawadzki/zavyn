<?php
/**
 * Runs when Zavyn Core is deleted from the Plugins screen (not on deactivation): removes the saved handover profiles,
 * the report settings, the setup flag, feature and module switches and the report cron event, plus the legacy
 * licence data below, on every site of a network. Standalone: the plugin's classes are not loaded here.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Legacy: before 1.0.0 Zavyn had paid tiers, and sites that used them may still hold the licence key and state
// options (zavyn_license_key, zavyn_license_state), the daily zavyn_license_check cron event and the store update
// cache (zavyn_updates site transient). Nothing writes them any more; uninstall still removes them.
$zavyn_cleanup = static function (): void {
    foreach (['zavyn_license_key', 'zavyn_license_state', 'zavyn_handover_library', 'zavyn_report', 'zavyn_setup_done', 'zavyn_features', 'zavyn_modules'] as $option) {
        delete_option($option);
    }
    wp_clear_scheduled_hook('zavyn_license_check');
    wp_clear_scheduled_hook('zavyn_report_send');
};

if (is_multisite()) {
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $zavyn_site) {
        switch_to_blog((int) $zavyn_site);
        $zavyn_cleanup();
        restore_current_blog();
    }
    // The network handover keeps each admin's last result for ten minutes (zavyn_network_handover_<user ID>).
    global $wpdb;
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s OR meta_key LIKE %s", $wpdb->esc_like('_site_transient_zavyn_network_handover_') . '%', $wpdb->esc_like('_site_transient_timeout_zavyn_network_handover_') . '%'));
    wp_cache_flush();
} else {
    $zavyn_cleanup();
}
delete_site_transient('zavyn_updates'); // legacy store update cache
