<?php
if (!defined('WP_UNINSTALL_PLUGIN')) exit;
require_once __DIR__.'/includes/core.php';
sag_each_site(function(){
    wp_clear_scheduled_hook('sag_daily_cleanup');
    $s=sag_settings();
    if (empty($s['delete_data'])) return;
    global $wpdb;
    $wpdb->query('DROP TABLE IF EXISTS '.sag_table());
    delete_option('sag_settings');
    // Only plugin-owned transient keys; expired entries are also handled by WordPress.
    foreach (array('_transient_sag_rl_','_transient_timeout_sag_rl_') as $prefix) {
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",$wpdb->esc_like($prefix).'%'));
    }
});
