<?php
/**
 * Helper functions for the plugin.
 *
 * @package    WooProductInquiryButton
 * @subpackage WooProductInquiryButton
 */

if (!defined('WPINC')) {
    die;
}

/**
 * Get plugin settings
 *
 * @since    1.0.0
 * @return   array    The plugin settings.
 */
function wpib_get_settings() {
    return get_option('wpib_settings', array());
}

/**
 * Check if inquiries are enabled for a product
 *
 * @since    1.0.0
 * @param    int       $product_id    The product ID.
 * @return   bool                     Whether inquiries are enabled.
 */
function wpib_is_inquiry_enabled($product_id) {
    $settings = wpib_get_settings();
    $product = wc_get_product($product_id);
    
    if (!$product) {
        return false;
    }
    
    // Check if inquiries are disabled for this specific product
    $disable_inquiry = get_post_meta($product_id, '_wpib_disable_inquiry', true);
    if ($disable_inquiry === '1') {
        return false;
    }
    
    // Check if inquiries are enabled for this product type
    $product_type = $product->get_type();
    
    if ($product_type === 'simple' && (!isset($settings['enable_for_simple_products']) || $settings['enable_for_simple_products'] !== 'yes')) {
        return false;
    }
    
    if ($product_type === 'variable' && (!isset($settings['enable_for_variable_products']) || $settings['enable_for_variable_products'] !== 'yes')) {
        return false;
    }
    
    return true;
}

/**
 * Get inquiries for a product
 *
 * @since    1.0.0
 * @param    int       $product_id    The product ID.
 * @return   array                    Array of inquiries.
 */
function wpib_get_product_inquiries($product_id) {
    global $wpdb;
    
    $table_name = esc_sql( $wpdb->prefix . 'wpib_inquiries' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
    
    $inquiries = $wpdb->get_results($wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        "SELECT * FROM $table_name WHERE product_id = %d ORDER BY created_at DESC",
        $product_id
    ));
    
    return $inquiries;
}

/**
 * Get inquiry count for a product
 *
 * @since    1.0.0
 * @param    int       $product_id    The product ID.
 * @return   int                      Number of inquiries.
 */
function wpib_get_product_inquiry_count($product_id) {
    global $wpdb;
    
    $table_name = esc_sql( $wpdb->prefix . 'wpib_inquiries' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
    
    $count = $wpdb->get_var($wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        "SELECT COUNT(*) FROM $table_name WHERE product_id = %d",
        $product_id
    ));
    
    return intval($count);
}

/**
 * Get formatted inquiry status text
 *
 * @since    1.0.0
 * @param    string    $status    The inquiry status.
 * @return   string              Formatted status text.
 */
function wpib_get_inquiry_status_text($status) {
    switch ($status) {
        case 'pending':
            return __('Pending', 'whm-inquiry-button-for-woocommerce');
        case 'responded':
            return __('Responded', 'whm-inquiry-button-for-woocommerce');
        case 'converted':
            return __('Converted to Order', 'whm-inquiry-button-for-woocommerce');
        case 'closed':
            return __('Closed', 'whm-inquiry-button-for-woocommerce');
        default:
            return ucfirst($status);
    }
}

/**
 * Get inquiry status CSS class
 *
 * @since    1.0.0
 * @param    string    $status    The inquiry status.
 * @return   string              CSS class.
 */
function wpib_get_inquiry_status_class($status) {
    switch ($status) {
        case 'pending':
            return 'wpib-status-pending';
        case 'responded':
            return 'wpib-status-responded';
        case 'converted':
            return 'wpib-status-converted';
        case 'closed':
            return 'wpib-status-closed';
        default:
            return 'wpib-status-' . $status;
    }
}

/**
 * Check if premium features are available
 *
 * @since    1.0.0
 * @return   bool    Whether premium features are available.
 */
function wpib_is_active() {
    $license_manager = new WPIB_License_Manager();
    return $license_manager->is_active();
}

/**
 * Generate inquiry form HTML
 *
 * @since    1.0.0
 * @param    int       $product_id    The product ID.
 * @param    string    $form_title    The form title.
 * @return   string                   The form HTML.
 */
function wpib_get_inquiry_form($product_id, $form_title = '') {
    $settings = wpib_get_settings();
    $license_manager = new WPIB_License_Manager();
    
    // Get default form title if not provided
    if (empty($form_title)) {
        $form_title = isset($settings['form_title']) ? $settings['form_title'] : __('Product Inquiry', 'whm-inquiry-button-for-woocommerce');
        
        // Check if there's a custom form title for this product (premium feature)
        if ($license_manager->is_active()) {
            $custom_form_title = get_post_meta($product_id, '_wpib_custom_form_title', true);
            if (!empty($custom_form_title)) {
                $form_title = $custom_form_title;
            }
        }
    }
    
    // Create inquiry form
    $inquiry_form = new WPIB_Inquiry_Form($settings, $license_manager);
    return $inquiry_form->generate_form($product_id, $form_title);
}

/**
 * Generate inquiry button HTML
 *
 * @since    1.0.0
 * @param    int       $product_id     The product ID.
 * @param    string    $button_text    The button text.
 * @param    string    $button_color   The button color.
 * @param    string    $text_color     The text color.
 * @param    string    $class          Additional CSS classes.
 * @return   string                    The button HTML.
 */
function wpib_get_inquiry_button($product_id, $button_text = '', $button_color = '', $text_color = '', $class = '') {
    $settings = wpib_get_settings();
    
    // Check if inquiries are enabled for this product
    if (!wpib_is_inquiry_enabled($product_id)) {
        return '';
    }
    
    // Get button text
    if (empty($button_text)) {
        // Check if there's a custom button text for this product
        $custom_button_text = get_post_meta($product_id, '_wpib_custom_button_text', true);
        if (!empty($custom_button_text)) {
            $button_text = $custom_button_text;
        } else {
            // Use global settings
            $button_text = isset($settings['button_text']) ? $settings['button_text'] : __('Request a Quote', 'whm-inquiry-button-for-woocommerce');
        }
    }
    
    // Get button colors
    if (empty($button_color)) {
        $button_color = isset($settings['button_color']) ? $settings['button_color'] : '#0073aa';
    }
    
    if (empty($text_color)) {
        $text_color = isset($settings['button_text_color']) ? $settings['button_text_color'] : '#ffffff';
    }
    
    // Add custom class
    $custom_class = !empty($class) ? ' ' . esc_attr($class) : '';
    
    // Build style attribute
    $style = 'background-color: ' . esc_attr($button_color) . '; color: ' . esc_attr($text_color) . ';';
    
    // Build button HTML
    $output = '<button type="button" class="wpib-button' . $custom_class . '" data-product-id="' . esc_attr($product_id) . '" style="' . esc_attr($style) . '">';
    $output .= esc_html($button_text);
    $output .= '</button>';
    
    return $output;
}

/**
 * Get quote cart URL
 *
 * @since    1.0.0
 * @return   string    The quote cart URL.
 */
function wpib_get_quote_cart_url() {
    $settings = wpib_get_settings();
    
    // Get quote cart page ID from settings
    $quote_cart_page_id = isset($settings['quote_cart_page_id']) ? intval($settings['quote_cart_page_id']) : 0;
    
    if ($quote_cart_page_id) {
        return get_permalink($quote_cart_page_id);
    }
    
    return '';
}

/**
 * Get quote cart items count
 *
 * @since    1.0.0
 * @return   int    Number of items in the quote cart.
 */
function wpib_get_quote_cart_count() {
    // Check if premium features are available
    if (!wpib_is_active()) {
        return 0;
    }
    
    // Try to get from cookie
    $cart_items = array();
    
    if (isset($_COOKIE['wpib_quote_cart'])) {
        $cart_cookie = sanitize_text_field( wp_unslash( $_COOKIE['wpib_quote_cart'] ) );
        $cart_data = json_decode(wp_unslash($cart_cookie), true);
        
        if (is_array($cart_data)) {
            $cart_items = $cart_data;
        }
    }
    
    return count($cart_items);
}