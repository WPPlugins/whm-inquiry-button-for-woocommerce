<?php
/**
 * Template: public/views/inquiry-button.php
 * Variables injected from WPIB_Public::display_inquiry_button().
 *
 * @var int    $product_id
 * @var string $button_text
 * @var string $btn_color
 * @var string $txt_color
 * @var bool   $license_manager->is_premium()
 * @var array  $settings
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wpib-button-wrap">
    <button type="button"
            class="wpib-button"
            data-product-id="<?php echo esc_attr( $product_id ); ?>"
            style="background-color:<?php echo esc_attr( $btn_color ); ?>;color:<?php echo esc_attr( $txt_color ); ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
        </svg>
        <span><?php echo esc_html( $button_text ); ?></span>
    </button>

    <?php if ( $license_manager->is_premium() && isset( $settings['enable_whatsapp'] ) && 'yes' === $settings['enable_whatsapp'] && ! empty( $settings['whatsapp_number'] ) ) : ?>
    <button type="button"
            class="wpib-button wpib-button--whatsapp"
            data-product-id="<?php echo esc_attr( $product_id ); ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
            <path d="M12 0C5.373 0 0 5.373 0 12c0 2.079.535 4.037 1.475 5.739L.057 23.643a.5.5 0 00.623.623l5.906-1.417A11.945 11.945 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 22c-1.905 0-3.692-.524-5.22-1.432l-.375-.225-3.875.929.93-3.875-.224-.375A9.956 9.956 0 012 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z"/>
        </svg>
        <span><?php echo esc_html( $settings['whatsapp_button_text'] ?? __( 'Ask on WhatsApp', 'whm-inquiry-button-for-woocommerce' ) ); ?></span>
    </button>
    <?php endif; ?>

    <?php if ( $license_manager->is_premium() && isset( $settings['enable_quote_cart'] ) && 'yes' === $settings['enable_quote_cart'] ) : ?>
    <button type="button"
            class="wpib-button wpib-button--quote"
            data-product-id="<?php echo esc_attr( $product_id ); ?>"
            style="border-color:<?php echo esc_attr( $btn_color ); ?>;color:<?php echo esc_attr( $btn_color ); ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2M12 12v4m-2-2h4" />
        </svg>
        <span><?php esc_html_e( 'Add to Quote Cart', 'whm-inquiry-button-for-woocommerce' ); ?></span>
    </button>
    <?php endif; ?>
</div>
