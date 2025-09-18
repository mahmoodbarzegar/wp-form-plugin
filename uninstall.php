<?php
// If uninstall not called from WordPress, then exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Drop the plugin table when uninstalling
global $wpdb;
$table = $wpdb->prefix . 'cfp_entries';
$wpdb->query('DROP TABLE IF EXISTS ' . $table);
