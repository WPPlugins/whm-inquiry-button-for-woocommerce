<?php
/**
 * Public-facing functionality.
 *
 * @since   2.0.0
 * @package WooProductInquiryButton
 */

defined( 'ABSPATH' ) || exit;

class WPIB_Public {

    private string               $plugin_name;
    private string               $version;
    private WPIB_License_Manager $license_manager;
    private array                $settings;

    public function __construct( string $plugin_name, string $version, WPIB_License_Manager $license_manager ) {
        $this->plugin_name     = $plugin_name;
        $this->version         = $version;
        $this->license_manager = $license_manager;
        $this->settings        = get_option( 'wpib_settings', [] );
    }

    // ── Assets ────────────────────────────────────────────────────────────

    public function enqueue_styles(): void {
        $show_on_loop = ! empty( $this->settings['show_on_category_page'] ) && 'yes' === $this->settings['show_on_category_page'];
        if ( ! is_product() && ! is_shop() && ! is_product_category() && ! is_product_tag() && ! $this->has_inquiry_shortcode() && ! $show_on_loop ) {
            return;
        }
        wp_enqueue_style(
            $this->plugin_name,
            WPIB_PLUGIN_URL . 'assets/css/wpib-public.css',
            [],
            $this->version
        );
    }

    public function enqueue_scripts(): void {
        $show_on_loop = ! empty( $this->settings['show_on_category_page'] ) && 'yes' === $this->settings['show_on_category_page'];
        if ( ! is_product() && ! is_shop() && ! is_product_category() && ! is_product_tag() && ! $this->has_inquiry_shortcode() && ! $show_on_loop ) {
            return;
        }
        wp_enqueue_script(
            $this->plugin_name,
            WPIB_PLUGIN_URL . 'assets/js/wpib-public.js',
            [ 'jquery' ],
            $this->version,
            true
        );
        wp_localize_script( $this->plugin_name, 'wpib_public', [
            'ajax_url'   => admin_url( 'admin-ajax.php' ),
            'nonce'      => wp_create_nonce( 'wpib_public_nonce' ),
            'is_premium' => $this->license_manager->is_premium() ? 'yes' : 'no',
            'i18n'       => [
                'required_field'  => __( 'This field is required.', 'whm-inquiry-button-for-woocommerce' ),
                'invalid_email'   => __( 'Please enter a valid email address.', 'whm-inquiry-button-for-woocommerce' ),
                'sending'         => __( 'Sending…', 'whm-inquiry-button-for-woocommerce' ),
                'success'         => $this->settings['success_message'] ?? __( 'Thank you! We will get back to you shortly.', 'whm-inquiry-button-for-woocommerce' ),
                'error'           => __( 'Something went wrong. Please try again.', 'whm-inquiry-button-for-woocommerce' ),
                'added_to_quote'  => __( 'Product added to your quote cart.', 'whm-inquiry-button-for-woocommerce' ),
                'view_quote_cart' => __( 'View Quote Cart', 'whm-inquiry-button-for-woocommerce' ),
                'close'           => __( 'Close', 'whm-inquiry-button-for-woocommerce' ),
            ],
        ] );
    }

    private function has_inquiry_shortcode(): bool {
        global $post;
        return $post && (
            has_shortcode( $post->post_content, 'product_inquiry_button' ) ||
            has_shortcode( $post->post_content, 'product_inquiry_form' ) ||
            has_shortcode( $post->post_content, 'product_quote_cart' )
        );
    }

    // ── Button on product page ────────────────────────────────────────────

    public function display_inquiry_button(): void {
        global $product;
        if ( ! $product ) {
            return;
        }

        if ( ! $this->is_inquiry_enabled_for_product( $product ) ) {
            return;
        }

        $product_id  = $product->get_id();
        $button_text = $this->get_button_text( $product_id );
        $btn_color   = $this->settings['button_color']      ?? '#2563eb';
        $txt_color   = $this->settings['button_text_color'] ?? '#ffffff';

        // Pro: hide price
        if ( $this->license_manager->is_premium() ) {
            $hide_global  = ! empty( $this->settings['global_hide_price'] ) && 'yes' === $this->settings['global_hide_price'];
            $hide_product = '1' === get_post_meta( $product_id, '_wpib_hide_price', true );
            if ( $hide_global || $hide_product ) {
                remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
                remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
            }
        }

        $thumbnail       = wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' );
        $sku             = $product->get_sku();
        $license_manager = $this->license_manager;
        $settings        = $this->settings; // pass all settings to view

        include WPIB_PLUGIN_DIR . 'public/views/inquiry-button.php';
    }

    // ── Button on category / shop loop pages ────────────────────────────────

    public function display_inquiry_button_loop(): void {
        global $product;
        if ( ! $product ) return;
        if ( ! $this->is_inquiry_enabled_for_product( $product ) ) return;

        $product_id      = $product->get_id();
        $button_text     = $this->get_button_text( $product_id );
        $btn_color       = $this->settings['button_color']      ?? '#6366f1';
        $txt_color       = $this->settings['button_text_color'] ?? '#ffffff';
        $settings        = $this->settings;
        $license_manager = $this->license_manager;

        // Render the full button template (includes WhatsApp + quote cart if Pro)
        include WPIB_PLUGIN_DIR . 'public/views/inquiry-button.php';
    }

    // ── AJAX: load form ────────────────────────────────────────────────────

    public function ajax_load_form(): void {
        check_ajax_referer( 'wpib_public_nonce', 'nonce' );

        $product_id = intval( $_POST['product_id'] ?? 0 );
        if ( ! $product_id ) {
            wp_send_json_error( [ 'message' => 'Invalid product.' ] );
        }

        $s          = $this->settings;
        $form_title = $this->get_form_title( $product_id );
        $is_pro     = $this->license_manager->is_premium();
        $uid        = 'wpib-' . $product_id;

        // Build each enabled field
        $fields = $s['form_fields'] ?? [
            'name'    => [ 'enabled' => true, 'required' => true,  'label' => __( 'Full Name',      'whm-inquiry-button-for-woocommerce' ) ],
            'email'   => [ 'enabled' => true, 'required' => true,  'label' => __( 'Email Address',  'whm-inquiry-button-for-woocommerce' ) ],
            'phone'   => [ 'enabled' => true, 'required' => false, 'label' => __( 'Phone Number',   'whm-inquiry-button-for-woocommerce' ) ],
            'message' => [ 'enabled' => true, 'required' => true,  'label' => __( 'Message',        'whm-inquiry-button-for-woocommerce' ) ],
        ];

        ob_start();
        ?>
        <form class="wpib-form" id="wpib-form-<?php echo esc_attr( $product_id ); ?>">

          <?php foreach ( $fields as $key => $f ) :
            if ( empty( $f['enabled'] ) ) continue;
            if ( $key === 'quantity' ) continue; // rendered separately as a spinner below
            $required = ! empty( $f['required'] );
            $label    = esc_html( $f['label'] ?? ucfirst( $key ) );
            $req_attr = $required ? 'required' : '';
            $req_star = $required ? '<span class="req">*</span>' : '';
          ?>
          <div class="wpib-fg">
            <label for="<?php echo esc_attr( $uid . '-' . $key ); ?>"><?php echo esc_html( $label ) . wp_kses( $req_star, [ 'span' => [ 'class' => [] ] ] ); ?></label>
            <?php if ( $key === 'message' ) : ?>
            <textarea
              id="<?php echo esc_attr( $uid . '-' . $key ); ?>"
              name="<?php echo esc_attr( $key ); ?>"
              class="wpib-textarea"
              placeholder="<?php echo esc_attr( $label ); ?>"
              <?php echo esc_attr( $req_attr ); ?>></textarea>
            <?php else : ?>
            <input
              type="<?php echo $key === 'email' ? 'email' : ( $key === 'phone' ? 'tel' : 'text' ); ?>"
              id="<?php echo esc_attr( $uid . '-' . $key ); ?>"
              name="<?php echo esc_attr( $key ); ?>"
              class="wpib-input"
              placeholder="<?php echo esc_attr( $label ); ?>"
              <?php echo esc_attr( $req_attr ); ?> />
            <?php endif; ?>
            <span class="wpib-field-err"></span>
          </div>
          <?php endforeach; ?>

          <?php if ( $is_pro && ! empty( $s['custom_fields'] ) ) :
            foreach ( $s['custom_fields'] as $cf ) :
              if ( empty( $cf['label'] ) ) continue;
              $cf_req = ! empty( $cf['required'] ) ? 'required' : '';
              $cf_star = ! empty( $cf['required'] ) ? '<span class="req">*</span>' : '';
          ?>
          <div class="wpib-fg">
            <label><?php echo esc_html( $cf['label'] ); ?><?php echo wp_kses( $cf_star, [ 'span' => [ 'class' => [] ] ] ); ?></label>
            <?php if ( ( $cf['type'] ?? 'text' ) === 'textarea' ) : ?>
            <textarea name="custom_<?php echo esc_attr( sanitize_key( $cf['label'] ) ); ?>" class="wpib-textarea" <?php echo esc_attr( $cf_req ); ?>></textarea>
            <?php else : ?>
            <input type="<?php echo esc_attr( $cf['type'] ?? 'text' ); ?>" name="custom_<?php echo esc_attr( sanitize_key( $cf['label'] ) ); ?>" class="wpib-input" <?php echo esc_attr( $cf_req ); ?> />
            <?php endif; ?>
            <span class="wpib-field-err"></span>
          </div>
          <?php endforeach; endif; ?>

          <!-- Quantity field (always last, always optional) -->
          <?php
          $qty_field = $fields['quantity'] ?? null;
          if ( $qty_field && ! empty( $qty_field['enabled'] ) ) : ?>
          <div class="wpib-fg">
            <label><?php echo esc_html( $qty_field['label'] ?? __( 'Quantity', 'whm-inquiry-button-for-woocommerce' ) ); ?></label>
            <div class="wpib-qty">
              <button type="button" class="wpib-qty-btn" data-dir="down">&#8722;</button>
              <input type="number" name="quantity" class="wpib-qty-input" value="1" min="1" max="9999" />
              <button type="button" class="wpib-qty-btn" data-dir="up">&#43;</button>
            </div>
          </div>
          <?php endif; ?>

          <div class="wpib-form-error"></div>

          <button type="button" class="wpib-submit"
            style="background:<?php echo esc_attr( $s['button_color'] ?? '#6366f1' ); ?>;color:<?php echo esc_attr( $s['button_text_color'] ?? '#fff' ); ?>">
            <span class="wpib-btn-txt"><?php esc_html_e( 'Send Inquiry', 'whm-inquiry-button-for-woocommerce' ); ?></span>
            <span class="wpib-spin"></span>
          </button>

        </form>
        <?php
        $form_html = ob_get_clean();

        wp_send_json_success( [
            'title'     => $form_title,
            'form_html' => $form_html,
        ] );
    }

    // ── AJAX: product info ─────────────────────────────────────────────────

    public function ajax_get_product_info(): void {
        check_ajax_referer( 'wpib_public_nonce', 'nonce' );

        $product_id = intval( $_POST['product_id'] ?? 0 );
        $product    = wc_get_product( $product_id );
        if ( ! $product ) {
            wp_send_json_error();
        }

        wp_send_json_success( [
            'name'      => $product->get_name(),
            'sku'       => $product->get_sku(),
            'thumbnail' => wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' ),
        ] );
    }

    // ── AJAX: submit inquiry ───────────────────────────────────────────────

    public function ajax_submit_inquiry(): void {
        check_ajax_referer( 'wpib_public_nonce', 'nonce' );

        $product_id = intval( $_POST['product_id'] ?? 0 );
        $name       = sanitize_text_field( $_POST['name']    ?? '' );
        $email      = sanitize_email(      $_POST['email']   ?? '' );
        $phone      = sanitize_text_field( $_POST['phone']   ?? '' );
        $message    = sanitize_textarea_field( $_POST['message'] ?? '' );
        $quantity   = max( 1, intval( $_POST['quantity'] ?? 1 ) );

        // Validate required fields — wp_send_json_error() dies, so return after each
        if ( ! $product_id ) {
            wp_send_json_error( [ 'message' => __( 'Invalid product.', 'whm-inquiry-button-for-woocommerce' ) ] );
            return;
        }

        if ( ! $name || ! $email || ! $message ) {
            wp_send_json_error( [ 'message' => __( 'Please fill in all required fields.', 'whm-inquiry-button-for-woocommerce' ) ] );
            return;
        }

        if ( ! is_email( $email ) ) {
            wp_send_json_error( [ 'message' => __( 'Please enter a valid email address.', 'whm-inquiry-button-for-woocommerce' ) ] );
            return;
        }

        // reCAPTCHA verification available in Pro version

        // Ensure table exists (safe to call on every submit — cached after first run)
        $this->maybe_create_table();

        global $wpdb;
        $table = $wpdb->prefix . 'wpib_inquiries'; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared

        $data = [
            'product_id' => $product_id,
            'name'       => $name,
            'email'      => $email,
            'phone'      => $phone,
            'message'    => $message,
            'quantity'   => $quantity,
            'status'     => 'pending',
            'ip_address' => sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ?? '' ),
            'created_at' => current_time( 'mysql' ),
            'updated_at' => current_time( 'mysql' ),
        ];

        $formats = [ '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' ];

        $inserted = $wpdb->insert( $table, $data, $formats ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared

        if ( false === $inserted ) {
            // Log the actual DB error for debugging
            // error_log( 'WPIB DB error: ' . $wpdb->last_error ); // removed for production
            wp_send_json_error( [ 'message' => __( 'Failed to save inquiry. Please try again.', 'whm-inquiry-button-for-woocommerce' ) ] );
            return;
        }

        $inquiry_id = $wpdb->insert_id; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared

        // Send email notifications (non-fatal — don't let email failure kill the response)
        try {
            $this->send_admin_notification( $inquiry_id, $product_id, $name, $email, $phone, $message, $quantity );
            $this->send_customer_confirmation( $inquiry_id, $product_id, $name, $email );
        } catch ( \Throwable $e ) {
            // error_log( 'WPIB email error: ' . $e->getMessage() ); // removed for production
        }

        // Fire webhook (Pro)
        if ( $this->license_manager->is_premium() && class_exists( 'WPIB_Premium' ) ) {
            $settings = get_option( 'wpib_settings', [] );
            $premium  = new WPIB_Premium( $settings, $this->license_manager );
            $inq_obj  = (object) [ 'id' => $inquiry_id, 'product_id' => $product_id, 'name' => $name, 'email' => $email, 'phone' => $phone, 'message' => $message, 'status' => 'pending', 'created_at' => current_time('mysql') ];
            $premium->fire_webhook( 'new_inquiry', $inq_obj );
        }

        wp_send_json_success( [
            'message'    => $this->settings['success_message'] ?? __( 'Thank you for your inquiry. We will get back to you shortly.', 'whm-inquiry-button-for-woocommerce' ),
            'inquiry_id' => $inquiry_id,
        ] );
    }

    /**
     * Ensure the inquiries table has all required columns.
     * Uses dbDelta so it safely adds missing columns without dropping data.
     * Cached via transient so it only runs once per hour.
     */
    private function maybe_create_table(): void {
        if ( get_transient( 'wpib_table_checked' ) ) {
            return;
        }

        global $wpdb;
        $charset = $wpdb->get_charset_collate(); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        $table   = $wpdb->prefix . 'wpib_inquiries'; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared

        // Full table definition — dbDelta adds any missing columns automatically
        $sql = "CREATE TABLE {$table} (
            id            BIGINT(20)    UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id    BIGINT(20)    UNSIGNED NOT NULL DEFAULT 0,
            name          VARCHAR(200)  NOT NULL DEFAULT '',
            email         VARCHAR(200)  NOT NULL DEFAULT '',
            phone         VARCHAR(50)            DEFAULT NULL,
            message       TEXT          NOT NULL,
            quantity      INT(11)       NOT NULL DEFAULT 1,
            status        VARCHAR(50)   NOT NULL DEFAULT 'pending',
            admin_response TEXT                  DEFAULT NULL,
            quote_amount  DECIMAL(10,2)           DEFAULT NULL,
            ip_address    VARCHAR(45)             DEFAULT NULL,
            followup_sent TINYINT(1)  NOT NULL DEFAULT 0,
            sla_alerted   TINYINT(1)  NOT NULL DEFAULT 0,
            created_at    DATETIME      NOT NULL  DEFAULT CURRENT_TIMESTAMP,
            updated_at    DATETIME      NOT NULL  DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY product_id (product_id),
            KEY status (status),
            KEY email (email(100)),
            KEY created_at (created_at)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        set_transient( 'wpib_table_checked', 1, HOUR_IN_SECONDS );
    }

    // ── AJAX: add to quote cart ────────────────────────────────────────────

    public function ajax_add_to_quote_cart(): void {
        check_ajax_referer( 'wpib_public_nonce', 'nonce' );
        if ( ! $this->license_manager->is_premium() ) {
            wp_send_json_error( [ 'message' => __( 'Pro feature.', 'whm-inquiry-button-for-woocommerce' ) ] );
        }

        $product_id  = intval( $_POST['product_id'] ?? 0 );
        $quantity    = max( 1, intval( $_POST['quantity'] ?? 1 ) );
        $cart        = $this->get_quote_cart();
        $found       = false;

        foreach ( $cart as &$item ) {
            if ( intval( $item['product_id'] ) === $product_id ) {
                $item['quantity'] += $quantity;
                $found = true;
                break;
            }
        }
        unset( $item );

        if ( ! $found ) {
            $cart[] = [ 'product_id' => $product_id, 'quantity' => $quantity ];
        }

        $this->save_quote_cart( $cart );
        wp_send_json_success( [ 'count' => count( $cart ), 'message' => __( 'Added to quote cart.', 'whm-inquiry-button-for-woocommerce' ) ] );
    }

    // ── AJAX: WhatsApp ─────────────────────────────────────────────────────

    public function ajax_prepare_whatsapp_message(): void {
        check_ajax_referer( 'wpib_public_nonce', 'nonce' );
        if ( ! $this->license_manager->is_premium() || empty( $this->settings['enable_whatsapp'] ) || 'yes' !== $this->settings['enable_whatsapp'] ) {
            wp_send_json_error( [ 'message' => 'Not available.' ] );
            return;
        }

        $product_id = intval( $_POST['product_id'] ?? 0 );
        $product    = wc_get_product( $product_id );
        if ( ! $product ) {
            wp_send_json_error();
        }

        $number   = preg_replace( '/[^0-9]/', '', $this->settings['whatsapp_number'] ?? '' );
        $template = $this->settings['whatsapp_message_template'] ?? "Hello! I'm interested in {product_name}: {product_url}";
        $msg      = str_replace(
            [ '{product_name}', '{product_url}', '{product_price}' ],
            [ $product->get_name(), get_permalink( $product_id ), $product->get_price_html() ],
            $template
        );

        wp_send_json_success( [ 'whatsapp_url' => 'https://wa.me/' . $number . '?text=' . rawurlencode( $msg ) ] );
    }

    // ── Private helpers ───────────────────────────────────────────────────

    private function is_inquiry_enabled_for_product( \WC_Product $product ): bool {
        if ( '1' === get_post_meta( $product->get_id(), '_wpib_disable_inquiry', true ) ) {
            return false;
        }
        $type = $product->get_type();
        if ( 'simple'   === $type && ( $this->settings['enable_for_simple']   ?? $this->settings['enable_for_simple_products'] ?? 'yes' ) !== 'yes' ) return false;
        if ( 'variable' === $type && ( $this->settings['enable_for_variable'] ?? $this->settings['enable_for_variable_products'] ?? 'yes' ) !== 'yes' ) return false;
        return true;
    }

    private function get_button_text( int $product_id ): string {
        $custom = get_post_meta( $product_id, '_wpib_custom_button_text', true );
        if ( ! empty( $custom ) ) {
            return $custom;
        }
        return $this->settings['button_text'] ?? __( 'Request a Quote', 'whm-inquiry-button-for-woocommerce' );
    }

    private function get_form_title( int $product_id ): string {
        if ( $this->license_manager->is_premium() ) {
            $custom = get_post_meta( $product_id, '_wpib_custom_form_title', true );
            if ( ! empty( $custom ) ) {
                return $custom;
            }
        }
        return $this->settings['form_title'] ?? __( 'Product Inquiry', 'whm-inquiry-button-for-woocommerce' );
    }

    private function get_quote_cart(): array {
        if ( ! isset( $_COOKIE['wpib_quote_cart'] ) ) {
            return [];
        }
        $data = json_decode( wp_unslash( sanitize_text_field( wp_unslash( $_COOKIE['wpib_quote_cart'] ) ) ), true );
        return is_array( $data ) ? $data : [];
    }

    private function save_quote_cart( array $cart ): void {
        setcookie( 'wpib_quote_cart', wp_wp_json_encode( $cart ), time() + DAY_IN_SECONDS * 7, COOKIEPATH, COOKIE_DOMAIN, is_ssl() );
    }

    private function send_admin_notification( int $inquiry_id, int $product_id, string $name, string $email, string $phone, string $message, int $quantity ): void {
        $admin_email = $this->settings['admin_email'] ?? get_option( 'admin_email' );
        $custom_email = get_post_meta( $product_id, '_wpib_custom_email', true );
        $to = $custom_email ?: $admin_email;

        $product = wc_get_product( $product_id );
        $subject = sprintf(
            // translators: %s and %d are replaced with dynamic values.
            $this->settings['notification_subject'] ?? __( '[%1\$s] New product inquiry for %2\$s', 'whm-inquiry-button-for-woocommerce' ),
            get_bloginfo( 'name' ),
            $product ? $product->get_name() : "Product #{$product_id}"
        );

        // translators: %s and %d are replaced with dynamic values.
        $body  = sprintf( __( 'New inquiry received (ID: %d)', 'whm-inquiry-button-for-woocommerce' ), $inquiry_id ) . "\n\n";
        // translators: %s and %d are replaced with dynamic values.
        $body .= sprintf( __( 'Product: %s', 'whm-inquiry-button-for-woocommerce' ), $product ? $product->get_name() : "ID #{$product_id}" ) . "\n";
        // translators: %s and %d are replaced with dynamic values.
        $body .= sprintf( __( 'From: %1\$s <%2\$s>', 'whm-inquiry-button-for-woocommerce' ), $name, $email ) . "\n";
        // translators: %s and %d are replaced with dynamic values.
        if ( $phone ) { $body .= sprintf( __( 'Phone: %s', 'whm-inquiry-button-for-woocommerce' ), $phone ) . "\n"; }
        // translators: %s and %d are replaced with dynamic values.
        if ( $quantity > 1 ) { $body .= sprintf( __( 'Quantity: %d', 'whm-inquiry-button-for-woocommerce' ), $quantity ) . "\n"; }
        $body .= "\n" . __( 'Message:', 'whm-inquiry-button-for-woocommerce' ) . "\n" . $message . "\n\n";
        $body .= admin_url( 'admin.php?page=wpib-inquiries&action=view&inquiry_id=' . $inquiry_id );

        wp_mail( $to, $subject, $body, [ 'Content-Type: text/plain; charset=UTF-8' ] );
    }

    private function send_customer_confirmation( int $inquiry_id, int $product_id, string $name, string $email ): void {
        $product = wc_get_product( $product_id );
        // translators: %s and %d are replaced with dynamic values.
        $subject = sprintf( __( 'We received your inquiry about %s', 'whm-inquiry-button-for-woocommerce' ), $product ? $product->get_name() : '' );
        // translators: %s and %d are replaced with dynamic values.
        $body    = sprintf( __( 'Dear %s,', 'whm-inquiry-button-for-woocommerce' ), $name ) . "\n\n";
        $body   .= __( 'Thank you for your inquiry. Our team will review it and get back to you soon.', 'whm-inquiry-button-for-woocommerce' ) . "\n\n";
        $body   .= sprintf( __( 'Best regards,', 'whm-inquiry-button-for-woocommerce' ) ) . "\n" . get_bloginfo( 'name' );

        wp_mail( $email, $subject, $body, [ 'Content-Type: text/plain; charset=UTF-8' ] );
    }

}
