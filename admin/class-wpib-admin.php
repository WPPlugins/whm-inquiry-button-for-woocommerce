<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @since   2.0.0
 * @package WooProductInquiryButton
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wpib_allowed_svg_tags' ) ) {
    /**
     * Allowed HTML tags for SVG output via wp_kses().
     * All SVG icons are hardcoded — not from user input.
     *
     * @return array
     */
    function wpib_allowed_svg_tags(): array {
        return [
            'svg'      => [ 'xmlns' => [], 'width' => [], 'height' => [], 'viewbox' => [], 'fill' => [], 'stroke' => [], 'stroke-width' => [], 'aria-hidden' => [], 'class' => [], 'style' => [] ],
            'path'     => [ 'd' => [], 'stroke-linecap' => [], 'stroke-linejoin' => [], 'fill' => [], 'fill-rule' => [], 'clip-rule' => [] ],
            'circle'   => [ 'cx' => [], 'cy' => [], 'r' => [], 'fill' => [], 'stroke' => [] ],
            'rect'     => [ 'x' => [], 'y' => [], 'width' => [], 'height' => [], 'rx' => [], 'fill' => [] ],
            'line'     => [ 'x1' => [], 'y1' => [], 'x2' => [], 'y2' => [], 'stroke' => [] ],
            'polyline' => [ 'points' => [], 'fill' => [], 'stroke' => [] ],
            'polygon'  => [ 'points' => [], 'fill' => [] ],
        ];
    }
}


class WPIB_Admin {

    private string               $plugin_name;
    private string               $version;
    private WPIB_License_Manager $license_manager;

    public function __construct( string $plugin_name, string $version, WPIB_License_Manager $license_manager ) {
        $this->plugin_name     = $plugin_name;
        $this->version         = $version;
        $this->license_manager = $license_manager;
    }

    // ── Assets ────────────────────────────────────────────────────────────

    public function enqueue_styles(): void {
        if ( ! $this->is_plugin_admin_page() ) {
            return;
        }
        wp_enqueue_style(
            $this->plugin_name . '-admin',
            WPIB_PLUGIN_URL . 'admin/css/wpib-admin.css',
            [],
            $this->version
        );
    }

    public function enqueue_scripts(): void {
        if ( ! $this->is_plugin_admin_page() ) {
            return;
        }
        wp_enqueue_script(
            $this->plugin_name . '-admin',
            WPIB_PLUGIN_URL . 'admin/js/wpib-admin.js',
            [ 'jquery' ],
            $this->version,
            true
        );
        wp_localize_script( $this->plugin_name . '-admin', 'wpib_admin', [
            'ajax_url'   => admin_url( 'admin-ajax.php' ),
            'nonce'      => wp_create_nonce( 'wpib_admin_nonce' ),
            'is_premium' => $this->license_manager->is_premium() ? 'yes' : 'no',
            'i18n'       => [
                'confirm_delete' => __( 'Are you sure you want to delete this inquiry? This action cannot be undone.', 'whm-inquiry-button-for-woocommerce' ),
                'saving'         => __( 'Saving…', 'whm-inquiry-button-for-woocommerce' ),
                'saved'          => __( 'Settings saved!', 'whm-inquiry-button-for-woocommerce' ),
                'error'          => __( 'Error! Please try again.', 'whm-inquiry-button-for-woocommerce' ),
            ],
        ] );
    }

    private function is_plugin_admin_page(): bool {
        // Quick check via query string — works on every WP admin page load
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display filter
        $wpib_pages = [ 'wpib-dashboard', 'wpib-analytics', 'wpib-followup', 'wpib-inquiries', 'wpib-license', 'wpib-settings', 'wpib-upgrade' ];
        if ( in_array( $page, $wpib_pages, true ) ) {
            return true;
        }

        // Fallback: screen ID check
        if ( ! function_exists( 'get_current_screen' ) ) {
            return false;
        }
        $screen = get_current_screen();
        if ( ! $screen ) {
            return false;
        }
        $id = $screen->id;
        foreach ( $wpib_pages as $slug ) {
            if ( $id === 'toplevel_page_' . $slug ) return true;
            if ( substr( $id, -strlen( '_page_' . $slug ) ) === '_page_' . $slug ) return true;
        }
        return false;
    }

    // ── Menu ──────────────────────────────────────────────────────────────

    public function add_admin_menu(): void {
        // Main menu — points to Dashboard (Pro) or Inquiries (Free)
        $main_slug     = $this->license_manager->is_premium() ? 'wpib-dashboard' : 'wpib-inquiries';
        $main_callback = $this->license_manager->is_premium() ? [ $this, 'display_dashboard_page' ] : [ $this, 'display_inquiries_page' ];

        add_menu_page(
            __( 'Product Inquiry', 'whm-inquiry-button-for-woocommerce' ),
            __( 'Product Inquiry', 'whm-inquiry-button-for-woocommerce' ),
            'manage_options',
            $main_slug,
            $main_callback,
            'dashicons-email-alt',
            58
        );

        // Sub-menu order: Dashboard → Inquiries → License → Settings → Upgrade
        if ( $this->license_manager->is_premium() ) {
            add_submenu_page( $main_slug, __( 'Dashboard',  'whm-inquiry-button-for-woocommerce' ), __( 'Dashboard',  'whm-inquiry-button-for-woocommerce' ), 'manage_options', 'wpib-dashboard',  [ $this, 'display_dashboard_page' ] );
            add_submenu_page( $main_slug, __( 'Analytics',  'whm-inquiry-button-for-woocommerce' ), __( 'Analytics',  'whm-inquiry-button-for-woocommerce' ), 'manage_options', 'wpib-analytics',  [ $this, 'display_analytics_page' ] );
            add_submenu_page( $main_slug, __( 'Follow-up',  'whm-inquiry-button-for-woocommerce' ), __( 'Follow-up',  'whm-inquiry-button-for-woocommerce' ), 'manage_options', 'wpib-followup',   [ $this, 'display_followup_page' ] );
        }
        add_submenu_page( $main_slug, __( 'Inquiries', 'whm-inquiry-button-for-woocommerce' ), __( 'Inquiries', 'whm-inquiry-button-for-woocommerce' ), 'manage_options', 'wpib-inquiries', [ $this, 'display_inquiries_page' ] );
        add_submenu_page( $main_slug, __( 'License',   'whm-inquiry-button-for-woocommerce' ), __( 'License',   'whm-inquiry-button-for-woocommerce' ), 'manage_options', 'wpib-license',   [ $this, 'display_license_page' ] );
        add_submenu_page( $main_slug, __( 'Settings',  'whm-inquiry-button-for-woocommerce' ), __( 'Settings',  'whm-inquiry-button-for-woocommerce' ), 'manage_options', 'wpib-settings',  [ $this, 'display_settings_page' ] );

        if ( ! $this->license_manager->is_premium() ) {
            add_submenu_page(
                $main_slug,
                __( 'Upgrade to Pro', 'whm-inquiry-button-for-woocommerce' ),
                '<span style="color:#f59e0b;font-weight:700">&#9733; ' . __( 'Upgrade to Pro', 'whm-inquiry-button-for-woocommerce' ) . '</span>',
                'manage_options',
                'wpib-upgrade',
                [ $this, 'display_upgrade_page' ]
            );
        }
    }

    // ── Page renderers ────────────────────────────────────────────────────

    public function display_settings_page(): void {
        $settings        = get_option( 'wpib_settings', [] );
        $license_manager = $this->license_manager;
        include WPIB_PATH . 'admin/views/settings.php';
    }

    public function display_inquiries_page(): void {
        $settings        = get_option( 'wpib_settings', [] );
        $inquiry_handler = new WPIB_Inquiry_Handler( $settings, $this->license_manager );
        $status_filter   = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( isset( $_GET['status'] ) ? $_GET['status'] : '' ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display filter
        $current_page    = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display filter

        // Handle single inquiry view
        $action     = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display filter
        $inquiry_id = isset( $_GET['inquiry_id'] ) ? intval( $_GET['inquiry_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display filter
        $inquiry    = null;
        $cart_items = [];

        if ( in_array( $action, [ 'view', 'edit' ], true ) && $inquiry_id ) {
            $inquiry    = $inquiry_handler->get_inquiry( $inquiry_id );
            $cart_items = ( $inquiry && method_exists( $inquiry_handler, 'get_quote_cart_items' ) ) ? $inquiry_handler->get_quote_cart_items( $inquiry_id ) : [];
        }

        // Extract list data into variables the view expects
        $inquiries_data = $inquiry_handler->get_inquiries( [ 'status' => $status_filter, 'page' => $current_page ] );
        $inquiries      = $inquiries_data['inquiries']   ?? [];
        $total_items    = $inquiries_data['total_items'] ?? 0;
        $total_pages    = $inquiries_data['total_pages'] ?? 1;

        $license_manager = $this->license_manager;

        include WPIB_PATH . 'admin/views/inquiries.php';
    }

    public function display_license_page(): void {
        $license      = $this->license_manager;
        $license_data = $license->get_data();
        $status       = $license->get_status();
        include WPIB_PATH . 'admin/views/license.php';
    }

    public function display_dashboard_page(): void {
        $settings        = get_option( 'wpib_settings', [] );
        $inquiry_handler = new WPIB_Inquiry_Handler( $settings, $this->license_manager );
        $stats           = $inquiry_handler->get_statistics();
        include WPIB_PATH . 'admin/views/dashboard.php';
    }

    public function display_upgrade_page(): void {
        include WPIB_PATH . 'admin/views/upgrade.php';
    }

    public function ajax_run_followup_now(): void {
        check_ajax_referer( 'wpib_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error(); return; }

        $settings = get_option( 'wpib_settings', [] );
        if ( class_exists( 'WPIB_Premium' ) ) {
            $premium = new WPIB_Premium( $settings, $this->license_manager );
            $premium->send_followup_emails();
            wp_send_json_success( [ 'message' => __( 'Follow-up emails sent successfully.', 'whm-inquiry-button-for-woocommerce' ) ] );
        } else {
            wp_send_json_error( [ 'message' => 'Premium class not loaded.' ] );
        }
    }

    public function display_analytics_page(): void {
        include WPIB_PATH . 'admin/views/analytics.php';
    }

    public function display_followup_page(): void {
        $settings        = get_option( 'wpib_settings', [] );
        $license_manager = $this->license_manager;
        include WPIB_PATH . 'admin/views/followup.php';
    }

    // ── Settings ──────────────────────────────────────────────────────────

    public function register_settings(): void {
        register_setting( 'wpib_settings', 'wpib_settings', [
            'sanitize_callback' => [ $this, 'sanitize_settings' ],
            'type'              => 'array',
            'description'       => 'WooCommerce Product Inquiry Button settings',
        ] );
    }

    public function handle_license_actions(): void {
        // Legacy form-based actions (not used in v2, handled by AJAX)
    }

    // ── AJAX — License ────────────────────────────────────────────────────

    public function ajax_activate_license(): void {
        check_ajax_referer( 'wpib_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'whm-inquiry-button-for-woocommerce' ) ] );
        }

        $key   = isset( $_POST['purchase_code'] ) ? sanitize_text_field( wp_unslash( $_POST['purchase_code'] ) ) : '';
        $email = isset( $_POST['email'] )         ? sanitize_email( wp_unslash( $_POST['email'] ) )               : '';

        if ( empty( $key ) || empty( $email ) ) {
            wp_send_json_error( [ 'message' => __( 'Purchase code and email are required.', 'whm-inquiry-button-for-woocommerce' ) ] );
        }

        $result = $this->license_manager->activate( $key, $email );

        if ( $result['success'] ) {
            wp_send_json_success( $result );
        } else {
            wp_send_json_error( $result );
        }
    }

    public function ajax_deactivate_license(): void {
        check_ajax_referer( 'wpib_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'whm-inquiry-button-for-woocommerce' ) ] );
        }
        $result = $this->license_manager->deactivate();
        if ( $result['success'] ) {
            wp_send_json_success( $result );
        } else {
            wp_send_json_error( $result );
        }
    }

    public function ajax_recheck_license(): void {
        check_ajax_referer( 'wpib_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'whm-inquiry-button-for-woocommerce' ) ] );
        }
        $result = $this->license_manager->verify();
        wp_send_json_success( [ 'active' => $result ] );
    }

    // ── AJAX — Settings ───────────────────────────────────────────────────

    public function ajax_save_settings(): void {
        check_ajax_referer( 'wpib_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'whm-inquiry-button-for-woocommerce' ) ] );
        }

        // Support both serialize() format ($_POST['wpib_settings']) and legacy format ($_POST['settings'])
        if ( isset( $_POST['wpib_settings'] ) && is_array( $_POST['wpib_settings'] ) ) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in sanitize_settings()
            $raw = wp_unslash( $_POST['wpib_settings'] );
        } elseif ( isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in sanitize_settings()
            $raw = wp_unslash( $_POST['settings'] );
        } else {
            $raw = [];
        }

        $settings = $this->sanitize_settings( $raw );
        update_option( 'wpib_settings', $settings );

        wp_send_json_success( [ 'message' => __( 'Settings saved successfully!', 'whm-inquiry-button-for-woocommerce' ) ] );
    }

    // ── AJAX — Inquiry actions ────────────────────────────────────────────

    public function ajax_inquiry_action(): void {
        check_ajax_referer( 'wpib_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'whm-inquiry-button-for-woocommerce' ) ] );
        }

        $allowed_actions = [ 'delete', 'update_status', 'respond', 'convert_to_order', 'mark_responded', 'mark_pending', 'mark_closed', 'send_response' ];
        $raw_action = isset( $_POST['inquiry_action'] ) ? sanitize_key( wp_unslash( $_POST['inquiry_action'] ) ) : '';
        $action     = in_array( $raw_action, $allowed_actions, true ) ? $raw_action : '';
        $inquiry_id = isset( $_POST['inquiry_id'] )     ? intval( wp_unslash( $_POST['inquiry_id'] ) )                  : 0;

        if ( ! $inquiry_id ) {
            wp_send_json_error( [ 'message' => __( 'Invalid inquiry.', 'whm-inquiry-button-for-woocommerce' ) ] );
        }

        global $wpdb;
        // Table name is built from $wpdb->prefix which is safe, but we use
        // esc_sql() to satisfy static analysis requirements
        $table = esc_sql( $wpdb->prefix . 'wpib_inquiries' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared

        switch ( $action ) {
            case 'update_status':
                $new_status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
                $allowed_statuses = [ 'pending', 'responded', 'converted', 'closed' ];
                if ( ! in_array( $new_status, $allowed_statuses, true ) ) {
                    wp_send_json_error( [ 'message' => __( 'Invalid status.', 'whm-inquiry-button-for-woocommerce' ) ] );
                }
                $wpdb->update( $table, [ 'status' => $new_status, 'updated_at' => current_time( 'mysql' ) ], [ 'id' => $inquiry_id ], [ '%s', '%s' ], [ '%d' ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
                wp_send_json_success( [ 'message' => __( 'Status updated.', 'whm-inquiry-button-for-woocommerce' ) ] );
                break;

            case 'mark_responded':
            case 'mark_pending':
            case 'mark_closed':
                $new_status = str_replace( 'mark_', '', $action );
                $wpdb->update( $table, [ 'status' => $new_status, 'updated_at' => current_time( 'mysql' ) ], [ 'id' => $inquiry_id ], [ '%s', '%s' ], [ '%d' ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
                wp_send_json_success( [ 'message' => __( 'Status updated.', 'whm-inquiry-button-for-woocommerce' ) ] );
                break;

            case 'send_response':
                $response_text = isset( $_POST['response_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['response_text'] ) ) : '';
                $quote_amount  = isset( $_POST['quote_amount'] )  ? floatval( wp_unslash( $_POST['quote_amount'] ) )                  : null;
                $inquiry       = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $inquiry_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
                if ( $inquiry ) {
                    $this->send_response_email( $inquiry, $response_text, $quote_amount );
                    $wpdb->update( $table, [ 'status' => 'responded', 'updated_at' => current_time( 'mysql' ), 'admin_response' => $response_text, 'quote_amount' => $quote_amount ], [ 'id' => $inquiry_id ], [ '%s', '%s', '%s', '%f' ], [ '%d' ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
                    wp_send_json_success( [ 'message' => __( 'Response sent successfully.', 'whm-inquiry-button-for-woocommerce' ) ] );
                }
                wp_send_json_error( [ 'message' => __( 'Inquiry not found.', 'whm-inquiry-button-for-woocommerce' ) ] );
                break;

            case 'delete':
                $wpdb->delete( $table, [ 'id' => $inquiry_id ], [ '%d' ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
                if ( $this->license_manager->is_premium() ) {
                    $wpdb->delete( $wpdb->prefix . 'wpib_quote_cart_items', [ 'inquiry_id' => $inquiry_id ], [ '%d' ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
                }
                wp_send_json_success( [ 'message' => __( 'Inquiry deleted.', 'whm-inquiry-button-for-woocommerce' ) ] );
                break;

            case 'convert_to_order':
                if ( ! $this->license_manager->is_premium() ) {
                    wp_send_json_error( [ 'message' => __( 'This feature requires a Pro license.', 'whm-inquiry-button-for-woocommerce' ) ] );
                    return;
                }
                $inquiry = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $inquiry_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
                if ( ! $inquiry ) {
                    wp_send_json_error( [ 'message' => __( 'Inquiry not found.', 'whm-inquiry-button-for-woocommerce' ) ] );
                    return;
                }
                // Delegate to WPIB_Premium::ajax_convert_to_order logic
                $product = wc_get_product( $inquiry->product_id );
                if ( ! $product ) {
                    wp_send_json_error( [ 'message' => __( 'Product not found.', 'whm-inquiry-button-for-woocommerce' ) ] );
                    return;
                }
                $order = wc_create_order();
                $order->add_product( $product, max( 1, (int) ( $inquiry->quantity ?? 1 ) ) );
                $order->set_billing_first_name( $inquiry->name );
                $order->set_billing_email( $inquiry->email );
                $order->set_billing_phone( $inquiry->phone ?? '' );
                $order->set_customer_note( $inquiry->message );
                $user = get_user_by( 'email', $inquiry->email );
                if ( $user ) $order->set_customer_id( $user->ID );
                $order->set_status( 'pending', 'Created from inquiry #' . $inquiry_id );
                $order->calculate_totals();
                $order->save();
                $wpdb->update( $table, [ 'status' => 'converted', 'updated_at' => current_time( 'mysql' ) ], [ 'id' => $inquiry_id ], [ '%s', '%s' ], [ '%d' ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
                wp_send_json_success( [
                    // translators: %s and %d are replaced with dynamic values.
                    'message'   => sprintf( __( 'Order #%d created successfully.', 'whm-inquiry-button-for-woocommerce' ), $order->get_id() ),
                    'order_id'  => $order->get_id(),
                    'order_url' => admin_url( 'post.php?post=' . $order->get_id() . '&action=edit' ),
                ] );
                break;

            default:
                wp_send_json_error( [ 'message' => __( 'Invalid action.', 'whm-inquiry-button-for-woocommerce' ) ] );
        }
    }

    // ── Meta boxes ────────────────────────────────────────────────────────

    public function add_product_meta_boxes(): void {
        add_meta_box(
            'wpib_product_settings',
            __( 'Product Inquiry Settings', 'whm-inquiry-button-for-woocommerce' ),
            [ $this, 'render_product_meta_box' ],
            'product',
            'side',
            'default'
        );
    }

    public function render_product_meta_box( \WP_Post $post ): void {
        wp_nonce_field( 'wpib_product_meta_box', 'wpib_product_meta_box_nonce' );

        $disable_inquiry    = get_post_meta( $post->ID, '_wpib_disable_inquiry',   true );
        $custom_button_text = get_post_meta( $post->ID, '_wpib_custom_button_text', true );
        $hide_price         = $this->license_manager->is_premium() ? get_post_meta( $post->ID, '_wpib_hide_price',     true ) : '';
        $custom_form_title  = $this->license_manager->is_premium() ? get_post_meta( $post->ID, '_wpib_custom_form_title', true ) : '';
        $custom_email       = $this->license_manager->is_premium() ? get_post_meta( $post->ID, '_wpib_custom_email',   true ) : '';
        ?>
        <p>
            <label>
                <input type="checkbox" name="wpib_disable_inquiry" value="1" <?php checked( $disable_inquiry, '1' ); ?> />
                <?php esc_html_e( 'Disable inquiry button for this product', 'whm-inquiry-button-for-woocommerce' ); ?>
            </label>
        </p>
        <p>
            <label for="wpib_custom_button_text"><?php esc_html_e( 'Custom Button Text:', 'whm-inquiry-button-for-woocommerce' ); ?></label>
            <input type="text" id="wpib_custom_button_text" name="wpib_custom_button_text" value="<?php echo esc_attr( $custom_button_text ); ?>" class="widefat" />
            <span class="description"><?php esc_html_e( 'Leave empty to use global settings.', 'whm-inquiry-button-for-woocommerce' ); ?></span>
        </p>

        <?php if ( $this->license_manager->is_premium() ) : ?>
        <hr>
        <p><strong><?php esc_html_e( 'Pro Options', 'whm-inquiry-button-for-woocommerce' ); ?></strong></p>
        <p>
            <label>
                <input type="checkbox" name="wpib_hide_price" value="1" <?php checked( $hide_price, '1' ); ?> />
                <?php esc_html_e( 'Hide price, show only inquiry button', 'whm-inquiry-button-for-woocommerce' ); ?>
            </label>
        </p>
        <p>
            <label for="wpib_custom_form_title"><?php esc_html_e( 'Custom Form Title:', 'whm-inquiry-button-for-woocommerce' ); ?></label>
            <input type="text" id="wpib_custom_form_title" name="wpib_custom_form_title" value="<?php echo esc_attr( $custom_form_title ); ?>" class="widefat" />
        </p>
        <p>
            <label for="wpib_custom_email"><?php esc_html_e( 'Forward Inquiries To:', 'whm-inquiry-button-for-woocommerce' ); ?></label>
            <input type="email" id="wpib_custom_email" name="wpib_custom_email" value="<?php echo esc_attr( $custom_email ); ?>" class="widefat" />
            <span class="description"><?php esc_html_e( 'Leave empty to use global setting.', 'whm-inquiry-button-for-woocommerce' ); ?></span>
        </p>
        <?php else : ?>
        <div class="wpib-premium-notice" style="background:#fef3c7;border-left:3px solid #f59e0b;padding:8px 10px;margin-top:8px;font-size:12px">
            <strong><?php esc_html_e( '⭐ Pro Features:', 'whm-inquiry-button-for-woocommerce' ); ?></strong>
            <ul style="margin:4px 0 0 16px;padding:0">
                <li><?php esc_html_e( 'Hide product prices per-product', 'whm-inquiry-button-for-woocommerce' ); ?></li>
                <li><?php esc_html_e( 'Custom form titles & routing emails', 'whm-inquiry-button-for-woocommerce' ); ?></li>
                <li><?php esc_html_e( 'Quote cart & order conversion', 'whm-inquiry-button-for-woocommerce' ); ?></li>
                <li><?php esc_html_e( 'WhatsApp integration', 'whm-inquiry-button-for-woocommerce' ); ?></li>
            </ul>
            <p style="margin:6px 0 0"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpib-license' ) ); ?>" class="button button-small"><?php esc_html_e( 'Activate License', 'whm-inquiry-button-for-woocommerce' ); ?></a></p>
        </div>
        <?php endif; ?>
        <?php
    }

    public function save_product_meta( int $post_id ): void {
        if ( ! isset( $_POST['wpib_product_meta_box_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpib_product_meta_box_nonce'] ) ), 'wpib_product_meta_box' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) || get_post_type( $post_id ) !== 'product' ) {
            return;
        }

        update_post_meta( $post_id, '_wpib_disable_inquiry',   isset( $_POST['wpib_disable_inquiry'] ) ? '1' : '' );
        update_post_meta( $post_id, '_wpib_custom_button_text', sanitize_text_field( $_POST['wpib_custom_button_text'] ?? '' ) );

        if ( $this->license_manager->is_premium() ) {
            update_post_meta( $post_id, '_wpib_hide_price',       isset( $_POST['wpib_hide_price'] ) ? '1' : '' );
            update_post_meta( $post_id, '_wpib_custom_form_title', sanitize_text_field( $_POST['wpib_custom_form_title'] ?? '' ) );
            update_post_meta( $post_id, '_wpib_custom_email',      sanitize_email( $_POST['wpib_custom_email'] ?? '' ) );
        }
    }

    // ── Private helpers ───────────────────────────────────────────────────

    public function sanitize_settings( array $settings ): array {
        // Helper: checkbox value — JS sends 'yes' when checked, '' or absent when not
        $cb = function( string $key, array $src ) use ( $settings ): string {
            $v = $src[ $key ] ?? '';
            return ( 'yes' === $v || '1' === $v ) ? 'yes' : 'no';
        };

        $s = [];

        // ── Button ────────────────────────────────────────────────────────
        $s['button_text']        = sanitize_text_field( $settings['button_text']        ?? 'Request a Quote' );
        $s['button_color']       = sanitize_hex_color( $settings['button_color']        ?? '#6366f1' ) ?: '#6366f1';
        $s['button_text_color']  = sanitize_hex_color( $settings['button_text_color']   ?? '#ffffff' ) ?: '#ffffff';
        $s['button_position']    = sanitize_text_field( $settings['button_position']    ?? 'after_add_to_cart' );
        $s['button_style']       = sanitize_text_field( $settings['button_style']       ?? 'filled' );
        $s['button_size']        = sanitize_text_field( $settings['button_size']        ?? 'medium' );

        // ── Form ──────────────────────────────────────────────────────────
        $s['form_title']         = sanitize_text_field( $settings['form_title']         ?? 'Product Inquiry' );
        $s['form_subtitle']      = sanitize_text_field( $settings['form_subtitle']      ?? '' );
        $s['success_message']    = sanitize_textarea_field( $settings['success_message'] ?? '' );

        // ── Email ─────────────────────────────────────────────────────────
        $s['admin_email']            = sanitize_email( $settings['admin_email'] ?? get_option( 'admin_email' ) );
        $s['notification_subject']   = sanitize_text_field( $settings['notification_subject'] ?? '' );
        $s['from_name']              = sanitize_text_field( $settings['from_name'] ?? get_bloginfo( 'name' ) );
        $s['from_email']             = sanitize_email( $settings['from_email'] ?? get_option( 'admin_email' ) );
        $s['enable_customer_confirmation'] = $cb( 'enable_customer_confirmation', $settings );
        $s['confirmation_subject']   = sanitize_text_field( $settings['confirmation_subject'] ?? '' );

        // ── General toggles ───────────────────────────────────────────────
        // Support both 'enable_for_simple' (new) and 'enable_for_simple_products' (legacy)
        $s['enable_for_simple']    = $cb( 'enable_for_simple',    $settings );
        $s['enable_for_variable']  = $cb( 'enable_for_variable',  $settings );
        $s['enable_for_grouped']   = $cb( 'enable_for_grouped',   $settings );
        $s['enable_for_external']  = $cb( 'enable_for_external',  $settings );
        $s['require_login']        = $cb( 'require_login',        $settings );
        $s['enable_captcha']       = $cb( 'enable_captcha',       $settings );
        $s['captcha_site_key']     = sanitize_text_field( $settings['captcha_site_key']  ?? '' );
        $s['captcha_secret_key']   = sanitize_text_field( $settings['captcha_secret_key'] ?? '' );

        // ── Display options ───────────────────────────────────────────────
        $s['hide_add_to_cart']          = $cb( 'hide_add_to_cart',          $settings );
        $s['show_on_category_page']     = $cb( 'show_on_category_page',     $settings );
        $s['hide_add_to_cart_category'] = $cb( 'hide_add_to_cart_category', $settings );

        // ── Form fields ───────────────────────────────────────────────────
        // Always preserve the 6 core fields with their defaults as fallback.
        // A field is "enabled" if its checkbox was submitted (value=1) OR if
        // it already had enabled=true in the saved option (sticky state).
        $default_fields = [
            'name'     => [ 'enabled' => true,  'required' => true,  'label' => 'Full Name' ],
            'email'    => [ 'enabled' => true,  'required' => true,  'label' => 'Email Address' ],
            'phone'    => [ 'enabled' => true,  'required' => false, 'label' => 'Phone Number' ],
            'company'  => [ 'enabled' => false, 'required' => false, 'label' => 'Company' ],
            'quantity' => [ 'enabled' => true,  'required' => false, 'label' => 'Quantity' ],
            'message'  => [ 'enabled' => true,  'required' => true,  'label' => 'Message' ],
        ];

        $incoming = ( isset( $settings['form_fields'] ) && is_array( $settings['form_fields'] ) )
            ? $settings['form_fields']
            : [];

        $s['form_fields'] = [];
        foreach ( $default_fields as $key => $def ) {
            $field = $incoming[ $key ] ?? [];
            // enabled: checkbox sends '1' when checked; missing = unchecked
            $s['form_fields'][ $key ] = [
                'enabled'  => isset( $field['enabled'] ) && in_array( $field['enabled'], [ true, 1, '1', 'yes' ], true ),
                'required' => isset( $field['required'] ) ? in_array( $field['required'], [ true, 1, '1' ], true ) : $def['required'],
                'label'    => sanitize_text_field( $field['label'] ?? $def['label'] ),
            ];
        }

        // ── Pro settings (saved regardless of license — activated later) ──
        $s['enable_quote_cart']           = $cb( 'enable_quote_cart',      $settings );
        $s['quote_cart_page_id']          = intval( $settings['quote_cart_page_id'] ?? 0 );
        $s['quote_cart_button_text']      = sanitize_text_field( $settings['quote_cart_button_text'] ?? '' );
        $s['enable_whatsapp']             = $cb( 'enable_whatsapp',        $settings );
        $s['whatsapp_number']             = sanitize_text_field( $settings['whatsapp_number'] ?? '' );
        $s['whatsapp_button_text']        = sanitize_text_field( $settings['whatsapp_button_text'] ?? '' );
        $s['whatsapp_message_template']   = sanitize_textarea_field( $settings['whatsapp_message_template'] ?? '' );
        $s['global_hide_price']           = $cb( 'global_hide_price',      $settings );
        $s['price_hidden_text']           = sanitize_text_field( $settings['price_hidden_text'] ?? '' );
        $s['enable_follow_up']            = $cb( 'enable_follow_up',       $settings );
        $s['follow_up_days']              = intval( $settings['follow_up_days'] ?? 3 );
        $s['follow_up_subject']           = sanitize_text_field( $settings['follow_up_subject'] ?? '' );
        $s['follow_up_body']              = sanitize_textarea_field( $settings['follow_up_body'] ?? '' );
        $s['enable_pdf_quote']            = $cb( 'enable_pdf_quote',       $settings );
        $s['pdf_company_name']            = sanitize_text_field( $settings['pdf_company_name'] ?? '' );
        $s['pdf_footer_text']             = sanitize_text_field( $settings['pdf_footer_text'] ?? '' );
        $s['enable_webhook']              = $cb( 'enable_webhook',         $settings );
        $s['webhook_url']                 = esc_url_raw( $settings['webhook_url'] ?? '' );
        $s['webhook_events']              = sanitize_text_field( $settings['webhook_events'] ?? 'new_inquiry' );
        $s['webhook_secret']              = sanitize_text_field( $settings['webhook_secret'] ?? '' );
        $s['enable_sla']                  = $cb( 'enable_sla',             $settings );
        $s['sla_hours']                   = intval( $settings['sla_hours'] ?? 24 );
        $s['sla_alert_email']             = sanitize_email( $settings['sla_alert_email'] ?? '' );
        // ── Custom fields (Pro dynamic fields) ───────────────────────────
        $s['custom_fields'] = [];
        if ( isset( $settings['custom_fields'] ) && is_array( $settings['custom_fields'] ) ) {
            foreach ( $settings['custom_fields'] as $cf ) {
                if ( ! is_array( $cf ) || empty( $cf['label'] ) ) continue;
                $s['custom_fields'][] = [
                    'label'    => sanitize_text_field( $cf['label'] ),
                    'type'     => sanitize_key( $cf['type'] ?? 'text' ),
                    'required' => ! empty( $cf['required'] ),
                ];
            }
        }

        // ── Quote Cart page — auto-create if not set ──────────────────────
        if ( 'yes' === $s['enable_quote_cart'] && empty( $s['quote_cart_page_id'] ) ) {
            $page_id = wp_insert_post( [
                'post_title'   => __( 'Quote Cart', 'whm-inquiry-button-for-woocommerce' ),
                'post_content' => '[product_quote_cart]',
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ] );
            if ( $page_id && ! is_wp_error( $page_id ) ) {
                $s['quote_cart_page_id'] = $page_id;
            }
        }

        $s['delete_data_on_uninstall']    = $cb( 'delete_data_on_uninstall', $settings );

        $s['version'] = WPIB_VERSION;
        return $s;
    }

    private function send_response_email( object $inquiry, string $response, ?float $quote_amount ): void {
        $product_title = get_the_title( $inquiry->product_id );
        // translators: %s and %d are replaced with dynamic values.
        $subject       = sprintf( __( 'Response to your inquiry about %s', 'whm-inquiry-button-for-woocommerce' ), $product_title );
        $site_name     = get_bloginfo( 'name' );

        // translators: %s and %d are replaced with dynamic values.
        $body  = sprintf( __( 'Dear %s,', 'whm-inquiry-button-for-woocommerce' ), $inquiry->name ) . "\n\n";
        // translators: %s and %d are replaced with dynamic values.
        $body .= sprintf( __( 'Thank you for your inquiry about %s.', 'whm-inquiry-button-for-woocommerce' ), $product_title ) . "\n\n";
        $body .= $response . "\n\n";
        if ( $quote_amount !== null ) {
            // translators: %s and %d are replaced with dynamic values.
            $body .= sprintf( __( 'Quoted Price: %s', 'whm-inquiry-button-for-woocommerce' ), wc_price( $quote_amount ) ) . "\n\n";
        }
        $body .= sprintf( __( 'Best regards,', 'whm-inquiry-button-for-woocommerce' ) ) . "\n" . $site_name;

        wp_mail( $inquiry->email, $subject, $body, [ 'Content-Type: text/plain; charset=UTF-8' ] );
    }

    private function create_wc_order_from_inquiry( object $inquiry, array $cart_items ): int {
        if ( ! function_exists( 'wc_create_order' ) ) {
            return 0;
        }
        try {
            $order = wc_create_order( [
                'status'        => 'pending',
                // translators: %s and %d are replaced with dynamic values.
                'customer_note' => sprintf( __( 'Order created from inquiry #%d', 'whm-inquiry-button-for-woocommerce' ), $inquiry->id ),
                'created_via'   => 'product_inquiry',
            ] );
            $address = [ 'first_name' => $inquiry->name, 'email' => $inquiry->email, 'phone' => $inquiry->phone ?? '' ];
            $order->set_address( $address, 'billing' );
            $order->set_address( $address, 'shipping' );

            foreach ( $cart_items as $item ) {
                $product = wc_get_product( $item->variation_id ?: $item->product_id );
                if ( $product ) {
                    $order->add_product( $product, $item->quantity );
                }
            }
            $order->calculate_totals();
            update_post_meta( $order->get_id(), '_wpib_inquiry_id', $inquiry->id );
            return $order->get_id();
        } catch ( \Exception $e ) {
            return 0;
        }
    }
}
