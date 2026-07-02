<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

delete_option('touchvers_base_url');
delete_option('touchvers_site_id');
delete_option('touchvers_secret_key');
delete_option('touchvers_last_handshake_status');

$table = $wpdb->prefix . 'touchvers_retry_queue';
$wpdb->query("DROP TABLE IF EXISTS {$table}");
