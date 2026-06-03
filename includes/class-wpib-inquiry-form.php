<?php
/**
 * Handles the inquiry form generation and validation.
 *
 * @since      1.0.0
 * @package    WooProductInquiryButton
 * @subpackage WooProductInquiryButton/includes
 */

class WPIB_Inquiry_Form {

    /**
     * The plugin settings.
     *
     * @since    1.0.0
     * @access   private
     * @var      array    $settings    The plugin settings.
     */
    private $settings;

    /**
     * License manager instance.
     *
     * @since    1.0.0
     * @access   private
     * @var      WPIB_License_Manager    $license_manager    The license manager instance.
     */
    private $license_manager;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param    array                   $settings          The plugin settings.
     * @param    WPIB_License_Manager    $license_manager   The license manager instance.
     */
    public function __construct($settings, $license_manager) {
        $this->settings = $settings;
        $this->license_manager = $license_manager;
    }

    /**
     * Generate the inquiry form HTML
     *
     * @since    1.0.0
     * @param    int      $product_id     The product ID.
     * @param    string   $form_title     The form title.
     * @param    bool     $quote_cart_mode Whether this is for the quote cart.
     * @return   string                   The form HTML.
     */
    public function generate_form($product_id, $form_title, $quote_cart_mode = false) {
        $output = '<div class="wpib-inquiry-form-container" style="display: none;" id="wpib-inquiry-form-' . esc_attr($product_id) . '">';
        
        $output .= '<div class="wpib-inquiry-form-wrapper">';
        $output .= '<div class="wpib-inquiry-form-header">';
        $output .= '<h3>' . esc_html($form_title) . '</h3>';
        $output .= '<button type="button" class="wpib-close-form">&times;</button>';
        $output .= '</div>';
        
        $output .= '<form class="wpib-inquiry-form" method="post">';
        
        // Add hidden fields
        $output .= '<input type="hidden" name="product_id" value="' . esc_attr($product_id) . '">';
        $output .= '<input type="hidden" name="quote_cart_mode" value="' . ($quote_cart_mode ? 'yes' : 'no') . '">';
        
        // Add field for variation ID (will be filled by JavaScript when applicable)
        $output .= '<input type="hidden" name="variation_id" value="0">';
        
        // Add field for quantity (will be filled by JavaScript)
        $output .= '<input type="hidden" name="quantity" value="1">';
        
        // Get form fields from settings
        $form_fields = isset($this->settings['form_fields']) ? $this->settings['form_fields'] : array();
        
        // Default fields if settings are empty
        if (empty($form_fields)) {
            $form_fields = array(
                'name' => array(
                    'enabled' => true,
                    'required' => true,
                    'label' => __('Your Name', 'whm-inquiry-button-for-woocommerce')
                ),
                'email' => array(
                    'enabled' => true,
                    'required' => true,
                    'label' => __('Your Email', 'whm-inquiry-button-for-woocommerce')
                ),
                'phone' => array(
                    'enabled' => true,
                    'required' => false,
                    'label' => __('Phone Number', 'whm-inquiry-button-for-woocommerce')
                ),
                'message' => array(
                    'enabled' => true,
                    'required' => true,
                    'label' => __('Your Message', 'whm-inquiry-button-for-woocommerce')
                ),
            );
        }
        
        // Generate form fields
        foreach ($form_fields as $field_key => $field) {
            // Skip disabled fields
            if (!isset($field['enabled']) || !$field['enabled']) {
                continue;
            }
            
            $required = isset($field['required']) && $field['required'];
            $label = isset($field['label']) ? $field['label'] : ucfirst($field_key);
            
            $output .= '<div class="wpib-form-field wpib-field-' . esc_attr($field_key) . '">';
            $output .= '<label for="wpib-' . esc_attr($field_key) . '-' . esc_attr($product_id) . '">';
            $output .= esc_html($label);
            
            if ($required) {
                $output .= ' <span class="wpib-required">*</span>';
            }
            
            $output .= '</label>';
            
            // Different input types based on field
            switch ($field_key) {
                case 'message':
                    $output .= '<textarea id="wpib-' . esc_attr($field_key) . '-' . esc_attr($product_id) . '" name="' . esc_attr($field_key) . '" rows="4"' . ($required ? ' required' : '') . '></textarea>';
                    break;
                    
                case 'email':
                    $output .= '<input type="email" id="wpib-' . esc_attr($field_key) . '-' . esc_attr($product_id) . '" name="' . esc_attr($field_key) . '"' . ($required ? ' required' : '') . '>';
                    break;
                    
                case 'phone':
                    $output .= '<input type="tel" id="wpib-' . esc_attr($field_key) . '-' . esc_attr($product_id) . '" name="' . esc_attr($field_key) . '"' . ($required ? ' required' : '') . '>';
                    break;
                    
                default:
                    $output .= '<input type="text" id="wpib-' . esc_attr($field_key) . '-' . esc_attr($product_id) . '" name="' . esc_attr($field_key) . '"' . ($required ? ' required' : '') . '>';
                    break;
            }
            
            $output .= '</div>';
        }
        
        // WhatsApp option (premium feature)
        if ($this->license_manager->is_premium() && isset($this->settings['enable_whatsapp']) && $this->settings['enable_whatsapp'] === 'yes') {
            $whatsapp_button_text = isset($this->settings['whatsapp_button_text']) ? $this->settings['whatsapp_button_text'] : __('Inquire via WhatsApp', 'whm-inquiry-button-for-woocommerce');
            
            $output .= '<div class="wpib-whatsapp-option">';
            $output .= '<button type="button" class="wpib-whatsapp-button" data-product-id="' . esc_attr($product_id) . '">';
            $output .= '<span class="wpib-whatsapp-icon"></span> ' . esc_html($whatsapp_button_text);
            $output .= '</button>';
            $output .= '</div>';
        }
        
        // Add submit button
        $output .= '<div class="wpib-form-submit">';
        $output .= '<button type="submit" class="wpib-submit-button">' . esc_html__('Submit Inquiry', 'whm-inquiry-button-for-woocommerce') . '</button>';
        $output .= '<span class="wpib-loading" style="display: none;"></span>';
        $output .= '</div>';
        
        // Add response message container
        $output .= '<div class="wpib-response-message"></div>';
        
        $output .= '</form>';
        $output .= '</div>'; // .wpib-inquiry-form-wrapper
        $output .= '</div>'; // .wpib-inquiry-form-container
        
        return $output;
    }

    /**
     * Generate the quote cart form HTML (premium feature)
     *
     * @since    1.0.0
     * @return   string    The quote cart form HTML.
     */
    public function generate_quote_cart_form() {
        // Check if premium is active
        if (!$this->license_manager->is_premium()) {
            return '<p>' . __('This feature requires a premium license.', 'whm-inquiry-button-for-woocommerce') . '</p>';
        }
        
        // Get quote cart items
        $cart_items = $this->get_quote_cart_items();
        
        if (empty($cart_items)) {
            return '<p>' . __('Your quote cart is empty.', 'whm-inquiry-button-for-woocommerce') . '</p>';
        }
        
        $output = '<div class="wpib-quote-cart-container">';
        
        // Cart items table
        $output .= '<table class="wpib-quote-cart-table">';
        $output .= '<thead>';
        $output .= '<tr>';
        $output .= '<th>' . __('Product', 'whm-inquiry-button-for-woocommerce') . '</th>';
        $output .= '<th>' . __('Quantity', 'whm-inquiry-button-for-woocommerce') . '</th>';
        $output .= '<th>' . __('Actions', 'whm-inquiry-button-for-woocommerce') . '</th>';
        $output .= '</tr>';
        $output .= '</thead>';
        $output .= '<tbody>';
        
        $is_empty = true;
        
        foreach ($cart_items as $item) {
            $product = wc_get_product($item['product_id']);
            if (!$product) {
                continue;
            }
            
            $is_empty = false;
            
            $product_name = $product->get_title();
            $product_url = get_permalink($product->get_id());
            
            // Add variation information if applicable
            $variation_details = '';
            if (!empty($item['variation_id'])) {
                $variation = wc_get_product($item['variation_id']);
                if ($variation) {
                    $attributes = $variation->get_variation_attributes();
                    $variation_details = ' (';
                    foreach ($attributes as $attribute => $value) {
                        $attribute_name = str_replace('attribute_', '', $attribute);
                        $variation_details .= wc_attribute_label($attribute_name) . ': ' . $value . ', ';
                    }
                    $variation_details = rtrim($variation_details, ', ') . ')';
                }
            }
            
            $output .= '<tr>';
            $output .= '<td><a href="' . esc_url($product_url) . '">' . esc_html($product_name) . '</a>' . esc_html($variation_details) . '</td>';
            $output .= '<td>' . esc_html($item['quantity']) . '</td>';
            $output .= '<td><button type="button" class="wpib-remove-cart-item" data-item-key="' . esc_attr($item['product_id'] . (empty($item['variation_id']) ? '' : '_' . $item['variation_id'])) . '">' . __('Remove', 'whm-inquiry-button-for-woocommerce') . '</button></td>';
            $output .= '</tr>';
        }
        
        if ($is_empty) {
            $output .= '<tr><td colspan="3">' . __('Your quote cart is empty.', 'whm-inquiry-button-for-woocommerce') . '</td></tr>';
        }
        
        $output .= '</tbody>';
        $output .= '</table>';
        
        // Only show form if cart is not empty
        if (!$is_empty) {
            // Get form title
            $form_title = isset($this->settings['quote_cart_form_title']) ? $this->settings['quote_cart_form_title'] : __('Request a Quote for These Items', 'whm-inquiry-button-for-woocommerce');
            
            // Generate inquiry form
            $output .= $this->generate_form(0, $form_title, true);
            
            // Show form by default on cart page
            wp_add_inline_script( 'wpib-public', 'jQuery(document).ready(function($) { $(".wpib-inquiry-form-container").show(); });' );
        }
        
        $output .= '</div>'; // .wpib-quote-cart-container
        
        return $output;
    }

    /**
     * Get quote cart items from cookie or session
     *
     * @since    1.0.0
     * @return   array    The quote cart items.
     */
    private function get_quote_cart_items() {
        // Check if premium is active
        if (!$this->license_manager->is_premium()) {
            return array();
        }
        
        // Try to get from cookie first
        $cart_items = array();
        
        if (isset($_COOKIE['wpib_quote_cart'])) {
            $cart_cookie = sanitize_text_field( wp_unslash( $_COOKIE['wpib_quote_cart'] ) );
            $cart_data = json_decode(wp_unslash($cart_cookie), true);
            
            if (is_array($cart_data)) {
                $cart_items = $cart_data;
            }
        }
        
        return $cart_items;
    }
}