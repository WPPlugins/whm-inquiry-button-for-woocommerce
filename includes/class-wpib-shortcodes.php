<?php
/**
 * Handles the plugin shortcodes.
 *
 * @since      1.0.0
 * @package    WooProductInquiryButton
 * @subpackage WooProductInquiryButton/includes
 */

class WPIB_Shortcodes {

    /**
     * License manager instance.
     *
     * @since    1.0.0
     * @access   private
     * @var      WPIB_License_Manager    $license_manager    The license manager instance.
     */
    private $license_manager;

    /**
     * Plugin settings.
     *
     * @since    1.0.0
     * @access   private
     * @var      array    $settings    The plugin settings.
     */
    private $settings;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param    WPIB_License_Manager    $license_manager    The license manager instance.
     */
    public function __construct($license_manager) {
        $this->license_manager = $license_manager;
        $this->settings = get_option('wpib_settings', array());
    }

    /**
     * Shortcode for displaying the inquiry button.
     *
     * @since    1.0.0
     * @param    array     $atts    Shortcode attributes.
     * @return   string             The shortcode output.
     */
    public function inquiry_button_shortcode($atts) {
        $atts = shortcode_atts(array(
            'product_id' => 0,
            'button_text' => '',
            'button_color' => '',
            'text_color' => '',
            'class' => '',
        ), $atts, 'product_inquiry_button');
        
        $product_id = intval($atts['product_id']);
        
        // Check if product exists
        $product = wc_get_product($product_id);
        if (!$product) {
            return '<p class="wpib-error">' . __('Product not found.', 'whm-inquiry-button-for-woocommerce') . '</p>';
        }
        
        // Check if inquiries are disabled for this specific product
        $disable_inquiry = get_post_meta($product_id, '_wpib_disable_inquiry', true);
        if ($disable_inquiry === '1') {
            return '';
        }
        
        // Get button text
        $button_text = !empty($atts['button_text']) ? $atts['button_text'] : '';
        
        if (empty($button_text)) {
            // Check if there's a custom button text for this product
            $custom_button_text = get_post_meta($product_id, '_wpib_custom_button_text', true);
            if (!empty($custom_button_text)) {
                $button_text = $custom_button_text;
            } else {
                // Use global settings
                $button_text = isset($this->settings['button_text']) ? $this->settings['button_text'] : __('Request a Quote', 'whm-inquiry-button-for-woocommerce');
            }
        }
        
        // Get button colors
        $button_color = !empty($atts['button_color']) ? $atts['button_color'] : '';
        $text_color = !empty($atts['text_color']) ? $atts['text_color'] : '';
        
        if (empty($button_color)) {
            $button_color = isset($this->settings['button_color']) ? $this->settings['button_color'] : '#0073aa';
        }
        
        if (empty($text_color)) {
            $text_color = isset($this->settings['button_text_color']) ? $this->settings['button_text_color'] : '#ffffff';
        }
        
        // Get custom class
        $custom_class = !empty($atts['class']) ? ' ' . esc_attr($atts['class']) : '';
        
        // Build style attribute
        $style = 'background-color: ' . esc_attr($button_color) . '; color: ' . esc_attr($text_color) . ';';
        
        // Build button HTML
        $output = '<button type="button" class="wpib-button' . $custom_class . '" data-product-id="' . esc_attr($product_id) . '" style="' . esc_attr($style) . '">';
        $output .= esc_html($button_text);
        $output .= '</button>';
        
        // Get form title
        $form_title = isset($this->settings['form_title']) ? $this->settings['form_title'] : __('Product Inquiry', 'whm-inquiry-button-for-woocommerce');
        
        // Check if there's a custom form title for this product (premium feature)
        if ($this->license_manager->is_premium()) {
            $custom_form_title = get_post_meta($product_id, '_wpib_custom_form_title', true);
            if (!empty($custom_form_title)) {
                $form_title = $custom_form_title;
            }
        }
        
        // Create inquiry form
        $inquiry_form = new WPIB_Inquiry_Form($this->settings, $this->license_manager);
        $output .= $inquiry_form->generate_form($product_id, $form_title);
        
        return $output;
    }

    /**
     * Shortcode for displaying the inquiry form.
     *
     * @since    1.0.0
     * @param    array     $atts    Shortcode attributes.
     * @return   string             The shortcode output.
     */
    public function inquiry_form_shortcode($atts) {
        $atts = shortcode_atts(array(
            'product_id' => 0,
            'form_title' => '',
        ), $atts, 'product_inquiry_form');
        
        $product_id = intval($atts['product_id']);
        
        // Check if product exists
        $product = wc_get_product($product_id);
        if (!$product) {
            return '<p class="wpib-error">' . __('Product not found.', 'whm-inquiry-button-for-woocommerce') . '</p>';
        }
        
        // Check if inquiries are disabled for this specific product
        $disable_inquiry = get_post_meta($product_id, '_wpib_disable_inquiry', true);
        if ($disable_inquiry === '1') {
            return '';
        }
        
        // Get form title
        $form_title = !empty($atts['form_title']) ? $atts['form_title'] : '';
        
        if (empty($form_title)) {
            // Check if there's a custom form title for this product (premium feature)
            if ($this->license_manager->is_premium()) {
                $custom_form_title = get_post_meta($product_id, '_wpib_custom_form_title', true);
                if (!empty($custom_form_title)) {
                    $form_title = $custom_form_title;
                }
            }
            
            // If still empty, use global settings
            if (empty($form_title)) {
                $form_title = isset($this->settings['form_title']) ? $this->settings['form_title'] : __('Product Inquiry', 'whm-inquiry-button-for-woocommerce');
            }
        }
        
        // Create inquiry form
        $inquiry_form = new WPIB_Inquiry_Form($this->settings, $this->license_manager);
        $output = $inquiry_form->generate_form($product_id, $form_title);
        
        // Show form by default when using this shortcode
        // Inline script moved to wp_add_inline_script for WP.org compliance
        wp_add_inline_script( 'wpib-public', 'jQuery(document).ready(function($) { $("#wpib-inquiry-form-' . esc_js($product_id) . '").show(); });' );
        
        return $output;
    }

    /**
     * Shortcode for displaying the quote cart (premium feature).
     *
     * @since    1.0.0
     * @param    array     $atts    Shortcode attributes.
     * @return   string             The shortcode output.
     */
    public function quote_cart_shortcode($atts) {
        // Check if premium is active
        if (!$this->license_manager->is_premium()) {
            return '<p class="wpib-premium-notice">' . __('This feature requires a premium license.', 'whm-inquiry-button-for-woocommerce') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'form_title' => '',
        ), $atts, 'product_quote_cart');
        
        // Get form title
        $form_title = !empty($atts['form_title']) ? $atts['form_title'] : '';
        
        if (empty($form_title)) {
            $form_title = isset($this->settings['quote_cart_form_title']) ? $this->settings['quote_cart_form_title'] : __('Request a Quote for These Items', 'whm-inquiry-button-for-woocommerce');
        }
        
        // Create inquiry form
        $inquiry_form = new WPIB_Inquiry_Form($this->settings, $this->license_manager);
        
        // Generate quote cart
        return $inquiry_form->generate_quote_cart_form();
    }
}