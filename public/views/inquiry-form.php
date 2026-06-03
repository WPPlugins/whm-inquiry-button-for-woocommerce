<?php
/**
 * Inquiry form template
 *
 * @package    WooProductInquiryButton
 * @subpackage WooProductInquiryButton/public/views
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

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

// Check if premium features are available
$is_premium = $this->license_manager->is_premium();
?>

<div class="wpib-inquiry-form-container" id="wpib-inquiry-form-<?php echo esc_attr($product->get_id()); ?>">
    <div class="wpib-inquiry-form-wrapper">
        <div class="wpib-inquiry-form-header">
            <h3><?php echo esc_html($form_title); ?></h3>
            <button type="button" class="wpib-close-form">&times;</button>
        </div>
        
        <form class="wpib-inquiry-form" method="post">
            <!-- Hidden fields -->
            <input type="hidden" name="product_id" value="<?php echo esc_attr($product->get_id()); ?>">
            <input type="hidden" name="variation_id" value="0">
            <input type="hidden" name="quantity" value="1">
            
            <!-- Form fields -->
            <?php foreach ($form_fields as $field_key => $field): ?>
                <?php 
                // Skip disabled fields
                if (!isset($field['enabled']) || !$field['enabled']) {
                    continue;
                }
                
                $required = isset($field['required']) && $field['required'];
                $label = isset($field['label']) ? $field['label'] : ucfirst($field_key);
                ?>
                <div class="wpib-form-field wpib-field-<?php echo esc_attr($field_key); ?>">
                    <label for="wpib-<?php echo esc_attr($field_key); ?>-<?php echo esc_attr($product->get_id()); ?>">
                        <?php echo esc_html($label); ?>
                        <?php if ($required): ?>
                            <span class="wpib-required">*</span>
                        <?php endif; ?>
                    </label>
                    
                    <?php if ($field_key === 'message'): ?>
                        <textarea 
                            id="wpib-<?php echo esc_attr($field_key); ?>-<?php echo esc_attr($product->get_id()); ?>" 
                            name="<?php echo esc_attr($field_key); ?>" 
                            rows="4"
                            <?php echo $required ? 'required' : ''; ?>
                        ></textarea>
                    <?php elseif ($field_key === 'email'): ?>
                        <input 
                            type="email" 
                            id="wpib-<?php echo esc_attr($field_key); ?>-<?php echo esc_attr($product->get_id()); ?>" 
                            name="<?php echo esc_attr($field_key); ?>"
                            <?php echo $required ? 'required' : ''; ?>
                        >
                    <?php elseif ($field_key === 'phone'): ?>
                        <input 
                            type="tel" 
                            id="wpib-<?php echo esc_attr($field_key); ?>-<?php echo esc_attr($product->get_id()); ?>" 
                            name="<?php echo esc_attr($field_key); ?>"
                            <?php echo $required ? 'required' : ''; ?>
                        >
                    <?php else: ?>
                        <input 
                            type="text" 
                            id="wpib-<?php echo esc_attr($field_key); ?>-<?php echo esc_attr($product->get_id()); ?>" 
                            name="<?php echo esc_attr($field_key); ?>"
                            <?php echo $required ? 'required' : ''; ?>
                        >
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <?php if ($is_premium && isset($this->settings['enable_whatsapp']) && $this->settings['enable_whatsapp'] === 'yes'): ?>
            <div class="wpib-whatsapp-option">
                <?php 
                $whatsapp_text = isset($this->settings['whatsapp_button_text']) ? $this->settings['whatsapp_button_text'] : __('Inquire via WhatsApp', 'whm-inquiry-button-for-woocommerce');
                ?>
                <button type="button" class="wpib-whatsapp-button" data-product-id="<?php echo esc_attr($product->get_id()); ?>">
                    <span class="wpib-whatsapp-icon"></span> <?php echo esc_html($whatsapp_text); ?>
                </button>
            </div>
            <?php endif; ?>
            
            <div class="wpib-form-submit">
                <button type="submit" class="wpib-submit-button"><?php esc_html_e('Submit Inquiry', 'whm-inquiry-button-for-woocommerce'); ?></button>
                <span class="wpib-loading" style="display: none;"></span>
            </div>
            
            <div class="wpib-response-message"></div>
        </form>
    </div>
</div>