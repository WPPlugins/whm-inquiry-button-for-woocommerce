<?php
/**
 * The core plugin class.
 *
 * @since   2.0.0
 * @package WooProductInquiryButton
 */

defined( 'ABSPATH' ) || exit;

class WPIB {

    protected WPIB_Loader           $loader;
    protected WPIB_License_Manager  $license_manager;
    protected string                $plugin_name = 'whm-inquiry-button-for-woocommerce';
    protected string                $version     = WPIB_VERSION;

    public function __construct() {
        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->define_shortcodes();
        $this->schedule_background_verify();
    }

    private function load_dependencies(): void {
        // Free version — Pro features not included
        $this->loader = new WPIB_Loader();
    }

    private function get_license_manager(): WPIB_License_Manager {
        if ( ! isset( $this->license_manager ) ) {
            $this->license_manager = new WPIB_License_Manager();
        }
        return $this->license_manager;
    }

    private function set_locale(): void {
        $i18n = new WPIB_i18n();
        $this->loader->add_action( 'plugins_loaded', $i18n, 'load_plugin_textdomain' );
    }

    private function define_admin_hooks(): void {
        $admin = new WPIB_Admin( $this->plugin_name, $this->version, $this->get_license_manager() );

        $this->loader->add_action( 'admin_enqueue_scripts',   $admin, 'enqueue_styles' );
        $this->loader->add_action( 'admin_enqueue_scripts',   $admin, 'enqueue_scripts' );
        $this->loader->add_action( 'admin_menu',              $admin, 'add_admin_menu' );
        $this->loader->add_action( 'admin_init',              $admin, 'register_settings' );
        $this->loader->add_action( 'admin_init',              $admin, 'handle_license_actions' );
        $this->loader->add_action( 'add_meta_boxes',          $admin, 'add_product_meta_boxes' );
        $this->loader->add_action( 'save_post',               $admin, 'save_product_meta' );

        // AJAX — admin
        $this->loader->add_action( 'wp_ajax_wpib_admin_save_settings',  $admin, 'ajax_save_settings' );
        $this->loader->add_action( 'wp_ajax_wpib_run_followup_now',      $admin, 'ajax_run_followup_now' );
        $this->loader->add_action( 'wp_ajax_wpib_admin_inquiry_action', $admin, 'ajax_inquiry_action' );

        // License AJAX — admin only
        $this->loader->add_action( 'wp_ajax_wpib_activate_license',   $admin, 'ajax_activate_license' );
        $this->loader->add_action( 'wp_ajax_wpib_deactivate_license', $admin, 'ajax_deactivate_license' );
        $this->loader->add_action( 'wp_ajax_wpib_recheck_license',    $admin, 'ajax_recheck_license' );
    }

    /**
     * Run dbDelta on upgrade — checks DB version option, runs if stale.
     * Safe to call on every load; exits early if already up to date.
     */
    public function maybe_upgrade_db(): void {
        if ( get_option( 'wpib_db_version' ) === WPIB_DB_VERSION ) {
            return;
        }
        WPIB_Activator::activate();
        delete_transient( 'wpib_table_checked' );

        // Explicitly add any columns that dbDelta might miss (ALTER TABLE is safe if column exists) // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        global $wpdb;
        $table = esc_sql( $wpdb->prefix . 'wpib_inquiries' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        $cols  = $wpdb->get_col( "DESC `{$table}`", 0 ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange

        if ( ! in_array( 'followup_sent', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE `{$table}` ADD COLUMN `followup_sent` TINYINT(1) NOT NULL DEFAULT 0" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        }
        if ( ! in_array( 'sla_alerted', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE `{$table}` ADD COLUMN `sla_alerted` TINYINT(1) NOT NULL DEFAULT 0" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        }
        if ( ! in_array( 'quote_amount', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE `{$table}` ADD COLUMN `quote_amount` DECIMAL(10,2) DEFAULT NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        }
        if ( ! in_array( 'admin_response', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE `{$table}` ADD COLUMN `admin_response` TEXT DEFAULT NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        }
        if ( ! in_array( 'quantity', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE `{$table}` ADD COLUMN `quantity` INT(11) NOT NULL DEFAULT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        }
        if ( ! in_array( 'ip_address', $cols, true ) ) {
            $wpdb->query( "ALTER TABLE `{$table}` ADD COLUMN `ip_address` VARCHAR(45) DEFAULT NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        }
    }

    private function define_public_hooks(): void {
        $public   = new WPIB_Public( $this->plugin_name, $this->version, $this->get_license_manager() );
        $settings = get_option( 'wpib_settings', [] );

        $this->loader->add_action( 'wp_enqueue_scripts', $public, 'enqueue_styles' );
        $this->loader->add_action( 'wp_enqueue_scripts', $public, 'enqueue_scripts' );

        // ── Single product page button ────────────────────────────────────────
        $this->loader->add_action( 'woocommerce_single_product_summary', $public, 'display_inquiry_button', 35 );

        // ── Display options — read fresh on every request via closure ─────────
        // Using closures means we read the SAVED option value at request time,
        // not at plugin-init time, so changes take effect immediately without
        // needing to deactivate/reactivate the plugin.

        // Hide Add to Cart on single product pages
        add_filter( 'woocommerce_is_purchasable', function( $purchasable, $product ) {
            $s = get_option( 'wpib_settings', [] );
            if ( ! empty( $s['hide_add_to_cart'] ) && 'yes' === $s['hide_add_to_cart'] ) {
                return false;
            }
            return $purchasable;
        }, 20, 2 );

        // Show button on category / shop / archive pages
        add_action( 'woocommerce_after_shop_loop_item', function() use ( $public ) {
            $s = get_option( 'wpib_settings', [] );
            if ( ! empty( $s['show_on_category_page'] ) && 'yes' === $s['show_on_category_page'] ) {
                $public->display_inquiry_button_loop();
            }
        }, 15 );

        // Hide Add to Cart in loop
        add_filter( 'woocommerce_loop_add_to_cart_link', function( $link ) {
            $s = get_option( 'wpib_settings', [] );
            if ( ! empty( $s['show_on_category_page'] ) && 'yes' === $s['show_on_category_page']
              && ! empty( $s['hide_add_to_cart_category'] ) && 'yes' === $s['hide_add_to_cart_category'] ) {
                return '';
            }
            return $link;
        }, 20 );

        // Core public AJAX — works for both logged-in and logged-out users
        $public_ajax = [
            'wpib_load_form'        => 'ajax_load_form',
            'wpib_get_product_info' => 'ajax_get_product_info',
            'wpib_submit_inquiry'   => 'ajax_submit_inquiry',
        ];
        foreach ( $public_ajax as $action => $method ) {
            $this->loader->add_action( 'wp_ajax_'        . $action, $public, $method );
            $this->loader->add_action( 'wp_ajax_nopriv_' . $action, $public, $method );
        }

        // Pro AJAX actions not available in free version
    }

    private function define_shortcodes(): void {
        $shortcodes = new WPIB_Shortcodes( $this->get_license_manager() );
        add_shortcode( 'wpib_inquiry_button', [ $shortcodes, 'inquiry_button_shortcode' ] );
        add_shortcode( 'wpib_inquiry_form',   [ $shortcodes, 'inquiry_form_shortcode' ] );

        if ( $this->get_license_manager()->is_premium() ) {
            add_shortcode( 'wpib_quote_cart', [ $shortcodes, 'quote_cart_shortcode' ] );
        }
    }

    /**
     * Schedule a weekly background license verification.
     */
    private function schedule_background_verify(): void {
        // Register 48h interval
        add_filter( 'cron_schedules', function ( $schedules ) {
            if ( ! isset( $schedules['wpib_48h'] ) ) {
                $schedules['wpib_48h'] = [ 'interval' => 172800, 'display' => 'Every 48 hours' ];
            }
            return $schedules;
        } );

        // Background verify every 48h
        if ( ! wp_next_scheduled( 'wpib_license_verify' ) ) {
            wp_schedule_event( time() + DAY_IN_SECONDS, 'wpib_48h', 'wpib_license_verify' );
        }
        add_action( 'wpib_license_verify', function () {
            $this->get_license_manager()->verify();
        } );
    }

    public function run(): void {
        // Run DB upgrade check on every load (exits immediately if version matches)
        $this->maybe_upgrade_db();
        $this->loader->run();
    }

    public function get_plugin_name(): string { return $this->plugin_name; }
    public function get_version(): string     { return $this->version; }
}
