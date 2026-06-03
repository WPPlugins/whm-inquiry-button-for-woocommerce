<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package    WooProductInquiryButton
 */

// If uninstall not called from WordPress, then exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Get plugin options
$wpib_settings = get_option('wpib_settings', array());

// Check if we should delete data on uninstall
$wpib_delete_data = isset($wpib_settings['delete_data_on_uninstall']) && $wpib_settings['delete_data_on_uninstall'] === 'yes';

if ($wpib_delete_data) {
    global $wpdb;
    
    // Delete plugin options
    delete_option('wpib_settings');
    delete_option('wpib_license');
    delete_option('wpib_installed_at');
    delete_option('wpib_deactivated_at');
    
    // Delete tables
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}wpib_inquiries"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}wpib_quote_cart_items"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
    
    // Delete post meta
    $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_wpib_%'"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
    
    // Clear any scheduled events
    wp_clear_scheduled_hook('wpib_license_check');
}