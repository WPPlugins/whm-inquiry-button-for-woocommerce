<?php
/**
 * Plugin activator — creates/upgrades DB tables.
 *
 * @package WooProductInquiryButton
 */

defined( 'ABSPATH' ) || exit;

class WPIB_Activator {

    public static function activate(): void {
        self::create_tables();
        self::set_default_options();
        update_option( 'wpib_db_version', WPIB_DB_VERSION ); // 2.1.0
        flush_rewrite_rules();
    }

    private static function create_tables(): void {
        global $wpdb;
        $charset = $wpdb->get_charset_collate(); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared

        $inquiries = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}wpib_inquiries (
            id            BIGINT(20)   UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id    BIGINT(20)   UNSIGNED NOT NULL DEFAULT 0,
            name          VARCHAR(200) NOT NULL DEFAULT '',
            email         VARCHAR(200) NOT NULL DEFAULT '',
            phone         VARCHAR(50)           DEFAULT NULL,
            message       TEXT         NOT NULL,
            quantity      INT(11)      NOT NULL DEFAULT 1,
            status        VARCHAR(50)  NOT NULL DEFAULT 'pending',
            admin_response TEXT                 DEFAULT NULL,
            quote_amount  DECIMAL(10,2)          DEFAULT NULL,
            ip_address    VARCHAR(45)            DEFAULT NULL,
            followup_sent TINYINT(1)  NOT NULL DEFAULT 0,
            sla_alerted   TINYINT(1)  NOT NULL DEFAULT 0,
            created_at    DATETIME     NOT NULL  DEFAULT CURRENT_TIMESTAMP,
            updated_at    DATETIME     NOT NULL  DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY product_id (product_id),
            KEY status (status),
            KEY email (email(100)),
            KEY created_at (created_at)
        ) $charset;";

        $cart_items = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}wpib_quote_cart_items (
            id           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            inquiry_id   BIGINT(20) UNSIGNED NOT NULL,
            product_id   BIGINT(20) UNSIGNED NOT NULL,
            variation_id BIGINT(20) UNSIGNED          DEFAULT NULL,
            quantity     INT(11)    NOT NULL DEFAULT 1,
            custom_data  LONGTEXT             DEFAULT NULL,
            PRIMARY KEY (id),
            KEY inquiry_id (inquiry_id),
            KEY product_id (product_id)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $inquiries );
        dbDelta( $cart_items );
    }

    private static function set_default_options(): void {
        if ( get_option( 'wpib_settings' ) ) {
            return; // Don't overwrite existing settings
        }

        update_option( 'wpib_settings', [
            'button_text'                  => __( 'Request a Quote', 'whm-inquiry-button-for-woocommerce' ),
            'button_color'                 => '#2563eb',
            'button_text_color'            => '#ffffff',
            'button_position'              => 'after_add_to_cart',
            'form_title'                   => __( 'Product Inquiry', 'whm-inquiry-button-for-woocommerce' ),
            'success_message'              => __( 'Thank you! We will get back to you shortly.', 'whm-inquiry-button-for-woocommerce' ),
            'admin_email'                  => get_option( 'admin_email' ),
            'notification_subject'         => '',
            'enable_for_simple_products'   => 'yes',
            'enable_for_variable_products' => 'yes',
            'enable_for_grouped_products'  => 'no',
            'require_login'                => 'no',
            'enable_captcha'               => 'no',
            'form_fields'                  => [
                'name'    => [ 'enabled' => true, 'required' => true,  'label' => __( 'Full Name', 'whm-inquiry-button-for-woocommerce' ) ],
                'email'   => [ 'enabled' => true, 'required' => true,  'label' => __( 'Email Address', 'whm-inquiry-button-for-woocommerce' ) ],
                'phone'   => [ 'enabled' => true, 'required' => false, 'label' => __( 'Phone Number', 'whm-inquiry-button-for-woocommerce' ) ],
                'message' => [ 'enabled' => true, 'required' => true,  'label' => __( 'Message', 'whm-inquiry-button-for-woocommerce' ) ],
                'quantity'=> [ 'enabled' => true, 'required' => false, 'label' => __( 'Quantity', 'whm-inquiry-button-for-woocommerce' ) ],
            ],
            'version' => WPIB_VERSION,
        ] );
    }
}
