<?php
/**
 * Quote cart template (Premium feature)
 *
 * @package    WooProductInquiryButton
 * @subpackage WooProductInquiryButton/public/views
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Check if premium is active
if (!$this->license_manager->is_premium()) {
    ?>
    <div class="wpib-premium-notice">
        <p><?php esc_html_e('This feature is only available in the premium version.', 'whm-inquiry-button-for-woocommerce'); ?></p>
        <p><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpib-license' ) ); ?>" class="button"><?php esc_html_e('Upgrade to Premium', 'whm-inquiry-button-for-woocommerce'); ?></a></p>
    </div>
    <?php
    return;
}

// Get quote cart items from cookie
$cart_items = array();
if (isset($_COOKIE['wpib_quote_cart'])) {
    $cart_cookie = sanitize_text_field( wp_unslash( $_COOKIE['wpib_quote_cart'] ) );
    $cart_data = json_decode(wp_unslash($cart_cookie), true);
    
    if (is_array($cart_data)) {
        $cart_items = $cart_data;
    }
}

// Get form title
$form_title = isset($this->settings['quote_cart_form_title']) ? $this->settings['quote_cart_form_title'] : __('Request a Quote for These Items', 'whm-inquiry-button-for-woocommerce');
?>

<div class="wpib-quote-cart-container">
    <?php if (empty($cart_items)): ?>
        <p><?php esc_html_e('Your quote cart is empty.', 'whm-inquiry-button-for-woocommerce'); ?></p>
        <p><a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="button"><?php esc_html_e('Browse Products', 'whm-inquiry-button-for-woocommerce'); ?></a></p>
    <?php else: ?>
        <table class="wpib-quote-cart-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('Product', 'whm-inquiry-button-for-woocommerce'); ?></th>
                    <th><?php esc_html_e('Quantity', 'whm-inquiry-button-for-woocommerce'); ?></th>
                    <th><?php esc_html_e('Actions', 'whm-inquiry-button-for-woocommerce'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cart_items as $item): 
                    $product_id = isset($item['product_id']) ? intval($item['product_id']) : 0;
                    $variation_id = isset($item['variation_id']) ? intval($item['variation_id']) : 0;
                    $quantity = isset($item['quantity']) ? intval($item['quantity']) : 1;
                    
                    if ($product_id <= 0) {
                        continue;
                    }
                    
                    // Get product
                    $product = wc_get_product($product_id);
                    if (!$product) {
                        continue;
                    }
                    
                    // Get product details
                    $product_title = $product->get_title();
                    $product_url = get_permalink($product_id);
                    
                    // Get variation details if applicable
                    $variation_details = '';
                    if ($variation_id > 0) {
                        $variation = wc_get_product($variation_id);
                        if ($variation) {
                            $attributes = $variation->get_variation_attributes();
                            if (!empty($attributes)) {
                                $variation_details = ' (';
                                $attribute_details = array();
                                
                                foreach ($attributes as $attribute => $value) {
                                    $attribute_name = str_replace('attribute_', '', $attribute);
                                    $attribute_details[] = wc_attribute_label($attribute_name) . ': ' . $value;
                                }
                                
                                $variation_details .= implode(', ', $attribute_details) . ')';
                            }
                        }
                    }
                    
                    // Item key for removing from cart
                    $item_key = $product_id . ($variation_id ? '_' . $variation_id : '');
                ?>
                <tr>
                    <td>
                        <a href="<?php echo esc_url($product_url); ?>"><?php echo esc_html($product_title . $variation_details); ?></a>
                    </td>
                    <td><?php echo esc_html($quantity); ?></td>
                    <td>
                        <button type="button" class="wpib-remove-cart-item" data-item-key="<?php echo esc_attr($item_key); ?>">
                            <?php esc_html_e('Remove', 'whm-inquiry-button-for-woocommerce'); ?>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="wpib-inquiry-form-container" style="display: block;">
            <div class="wpib-inquiry-form-wrapper">
                <div class="wpib-inquiry-form-header">
                    <h3><?php echo esc_html($form_title); ?></h3>
                </div>
                
                <form class="wpib-inquiry-form" method="post">
                    <!-- Hidden fields -->
                    <input type="hidden" name="product_id" value="0">
                    <input type="hidden" name="quote_cart_mode" value="yes">
                    
                    <!-- Form fields -->
                    <?php 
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
                    
                    foreach ($form_fields as $field_key => $field): 
                        // Skip disabled fields
                        if (!isset($field['enabled']) || !$field['enabled']) {
                            continue;
                        }
                        
                        $required = isset($field['required']) && $field['required'];
                        $label = isset($field['label']) ? $field['label'] : ucfirst($field_key);
                    ?>
                    <div class="wpib-form-field wpib-field-<?php echo esc_attr($field_key); ?>">
                        <label for="wpib-<?php echo esc_attr($field_key); ?>-cart">
                            <?php echo esc_html($label); ?>
                            <?php if ($required): ?>
                                <span class="wpib-required">*</span>
                            <?php endif; ?>
                        </label>
                        
                        <?php if ($field_key === 'message'): ?>
                            <textarea 
                                id="wpib-<?php echo esc_attr($field_key); ?>-cart" 
                                name="<?php echo esc_attr($field_key); ?>" 
                                rows="4"
                                <?php echo $required ? 'required' : ''; ?>
                                placeholder="<?php esc_attr_e('Please include any specific requirements or questions about the products in your quote cart.', 'whm-inquiry-button-for-woocommerce'); ?>"
                            ></textarea>
                        <?php elseif ($field_key === 'email'): ?>
                            <input 
                                type="email" 
                                id="wpib-<?php echo esc_attr($field_key); ?>-cart" 
                                name="<?php echo esc_attr($field_key); ?>"
                                <?php echo $required ? 'required' : ''; ?>
                            >
                        <?php elseif ($field_key === 'phone'): ?>
                            <input 
                                type="tel" 
                                id="wpib-<?php echo esc_attr($field_key); ?>-cart" 
                                name="<?php echo esc_attr($field_key); ?>"
                                <?php echo $required ? 'required' : ''; ?>
                            >
                        <?php else: ?>
                            <input 
                                type="text" 
                                id="wpib-<?php echo esc_attr($field_key); ?>-cart" 
                                name="<?php echo esc_attr($field_key); ?>"
                                <?php echo $required ? 'required' : ''; ?>
                            >
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    
                    <div class="wpib-form-submit">
                        <button type="submit" class="wpib-submit-button"><?php esc_html_e('Submit Quote Request', 'whm-inquiry-button-for-woocommerce'); ?></button>
                        <span class="wpib-loading" style="display: none;"></span>
                    </div>
                    
                    <div class="wpib-response-message"></div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>