<?php
/**
 * Fired during plugin deactivation.
 *
 * @since      1.0.0
 * @package    WooProductInquiryButton
 * @subpackage WooProductInquiryButton/includes
 */

class WPIB_Deactivator {

    /**
     * Deactivate the plugin.
     *
     * Actions to perform during plugin deactivation.
     *
     * @since    1.0.0
     */
    public static function deactivate() {
        // Do not delete data on deactivation, only flag deactivation date
        update_option('wpib_deactivated_at', current_time('timestamp'));
        
        // Clear scheduled events
        wp_clear_scheduled_hook('wpib_license_check');
    }

}