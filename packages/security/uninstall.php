<?php
/**
 * Runs when Zavyn Security is deleted from the Plugins screen (not on deactivation): removes its settings, the audit
 * log (its events hold IP addresses) and the login, XML-RPC and CSP rate-limit transients, on every site of a network.
 * Standalone: the plugin's classes are not loaded here.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

$zavyn_cleanup = static function (): void {
    global $wpdb;
    delete_option('zavyn_security');
    $prefixes = ['zavyn_security_audit_'];
    foreach (['zavyn_login_', 'zavyn_xmlrpc_', 'zavyn_csp_rl_'] as $transient) {
        $prefixes[] = '_transient_' . $transient;
        $prefixes[] = '_transient_timeout_' . $transient;
    }
    foreach ($prefixes as $prefix) {
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like($prefix) . '%'));
    }
    wp_cache_flush(); // the rows above were removed without the options API
};

if (is_multisite()) {
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $zavyn_site) {
        switch_to_blog((int) $zavyn_site);
        $zavyn_cleanup();
        restore_current_blog();
    }
} else {
    $zavyn_cleanup();
}
