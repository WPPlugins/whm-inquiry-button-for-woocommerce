<?php
/**
 * Define the internationalization functionality.
 *
 * @since      1.0.0
 * @package    WooProductInquiryButton
 * @subpackage WooProductInquiryButton/includes
 */

defined( 'ABSPATH' ) || exit;

class WPIB_i18n {

    /**
     * Load the plugin text domain for translation.
     * Not needed for WordPress.org hosted plugins since WP 4.6 — WordPress loads it automatically.
     *
     * @since    1.0.0
     */
    public function load_plugin_textdomain(): void {
        // WordPress automatically loads translations for plugins hosted on WordPress.org.
        // No manual call needed since WordPress 4.6.
    }
}
