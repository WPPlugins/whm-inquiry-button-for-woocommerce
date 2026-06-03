<?php
/**
 * Plugin Name:       WHM Inquiry Button for WooCommerce
 * Plugin URI:        https://wpcod.online
 * Description:       A professional inquiry & quote management system for WooCommerce stores. Lets customers submit product inquiries and get email responses. Upgrade to Pro for Quote Cart, WhatsApp, Analytics, Follow-up automation, and more.
 * Version:           2.0.0
 * Requires at least: 6.0
 * Requires Plugins: woocommerce
 * Requires PHP:      8.0
 * Author:            WHMDesign
 * Author URI:        https://whmdesign.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       whm-inquiry-button-for-woocommerce
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 *
 * @package WooProductInquiryButton
 */

defined( 'ABSPATH' ) || exit;

// ─── Declare WooCommerce HPOS compatibility ───────────────────────────────────
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

// ─── Constants ────────────────────────────────────────────────────────────────
define( 'WPIB_VERSION',      '2.0.0' );
define( 'WPIB_DB_VERSION',   '2.3.0' );
define( 'WPIB_FILE',         __FILE__ );
define( 'WPIB_PATH',         plugin_dir_path( __FILE__ ) );
define( 'WPIB_URL',          plugin_dir_url( __FILE__ ) );
define( 'WPIB_PLUGIN_DIR',   plugin_dir_path( __FILE__ ) );   // compat alias
define( 'WPIB_PLUGIN_URL',   plugin_dir_url( __FILE__ ) );    // compat alias
define( 'WPIB_BASENAME',     plugin_basename( __FILE__ ) );
define( 'WPIB_SLUG',         'whm-inquiry-button-for-woocommerce' );
define( 'WPIB_MENU_SLUG',    'wpib' );
define( 'WPIB_OPTION_PREFIX','wpib_' );

// ─── PSR-4 autoloader ─────────────────────────────────────────────────────────
if ( file_exists( WPIB_PATH . 'vendor/autoload.php' ) ) {
    require_once WPIB_PATH . 'vendor/autoload.php';
} else {
    spl_autoload_register( function ( string $class ): void {
        $prefix   = 'WPIB\\';
        $base_dir = WPIB_PATH . 'src/';
        $len      = strlen( $prefix );
        if ( strncmp( $prefix, $class, $len ) !== 0 ) {
            return;
        }
        $file = $base_dir . str_replace( '\\', '/', substr( $class, $len ) ) . '.php';
        if ( file_exists( $file ) ) {
            require $file;
        }
    } );
}

// ─── WooCommerce dependency guard ─────────────────────────────────────────────
function wpib_check_woocommerce(): bool {
    return class_exists( 'WooCommerce' );
}

function wpib_woocommerce_missing_notice(): void {
    $install_url = esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) );
    echo '<div class="notice notice-warning is-dismissible"><p>'
        . '<strong>' . esc_html__( 'WHM Inquiry Button for WooCommerce', 'whm-inquiry-button-for-woocommerce' ) . '</strong> &mdash; '
        . esc_html__( 'WooCommerce must be installed and activated for this plugin to work.', 'whm-inquiry-button-for-woocommerce' )
        . ' <a href="' . esc_url( $install_url ) . '">' . esc_html__( 'Install WooCommerce &rarr;', 'whm-inquiry-button-for-woocommerce' ) . '</a>'
        . '</p></div>';
}

// ─── Activation / Deactivation ────────────────────────────────────────────────
register_activation_hook( __FILE__, function () {
    if ( ! wpib_check_woocommerce() ) {
        // Deactivate silently and set a transient so we can show a friendly notice
        deactivate_plugins( plugin_basename( __FILE__ ) );
        set_transient( 'wpib_woocommerce_missing', true, 30 );
        return;
    }
    require_once WPIB_PATH . 'includes/class-wpib-activator.php';
    WPIB_Activator::activate();
} );

// Show the friendly notice after activation redirect
add_action( 'admin_notices', function () {
    if ( get_transient( 'wpib_woocommerce_missing' ) ) {
        delete_transient( 'wpib_woocommerce_missing' );
        $install_url = esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) );
        echo '<div class="notice notice-error is-dismissible"><p>'
            . '<strong>' . esc_html__( 'WHM Inquiry Button could not be activated.', 'whm-inquiry-button-for-woocommerce' ) . '</strong> '
            . esc_html__( 'WooCommerce must be installed and activated first.', 'whm-inquiry-button-for-woocommerce' )
            . ' <a href="' . esc_url( $install_url ) . '">' . esc_html__( 'Install WooCommerce', 'whm-inquiry-button-for-woocommerce' ) . '</a>'
            . '</p></div>';
    }
} );

register_deactivation_hook( __FILE__, function () {
    require_once WPIB_PATH . 'includes/class-wpib-deactivator.php';
    WPIB_Deactivator::deactivate();
} );

// ─── Legacy flat-file includes (non-autoloaded) ───────────────────────────────
function wpib_load_dependencies(): void {
    $files = [
        'wpib-functions.php',
        'includes/class-wpib-loader.php',
        'includes/class-wpib-i18n.php',
        'includes/class-wpib-license-manager.php',
        'includes/class-wpib-activator.php',
        'includes/class-wpib-deactivator.php',
        'includes/class-wpib-inquiry-handler.php',
        'includes/class-wpib-inquiry-form.php',
        'includes/class-wpib-shortcodes.php',
        'admin/class-wpib-admin.php',
        'public/class-wpib-public.php',
        'includes/class-wpib.php',
    ];
    foreach ( $files as $file ) {
        $path = WPIB_PATH . $file;
        if ( file_exists( $path ) ) {
            require_once $path;
        }
    }
}

// ─── Boot ─────────────────────────────────────────────────────────────────────
add_action( 'plugins_loaded', function (): void {
    if ( ! wpib_check_woocommerce() ) {
        add_action( 'admin_notices', 'wpib_woocommerce_missing_notice' );
        return;
    }
    wpib_load_dependencies();
    $plugin = new WPIB();
    $plugin->run();
}, 20 );
