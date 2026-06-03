<?php
/**
 * Template: admin/views/settings.php
 */
defined('ABSPATH') || exit;

$defaults = [
  'button_text'                  => __('Request a Quote','whm-inquiry-button-for-woocommerce'),
  'button_color'                 => '#6366f1',
  'button_text_color'            => '#ffffff',
  'button_position'              => 'after_add_to_cart',
  'button_style'                 => 'filled',
  'button_size'                  => 'medium',
  'button_icon'                  => 'chat',
  'form_title'                   => __('Product Inquiry','whm-inquiry-button-for-woocommerce'),
  'form_subtitle'                => '',
  'success_message'              => __('Thank you! We\'ll be in touch shortly.','whm-inquiry-button-for-woocommerce'),
  'enable_for_simple'            => 'yes',
  'enable_for_variable'          => 'yes',
  'enable_for_grouped'           => 'no',
  'enable_for_external'          => 'no',
  'require_login'                => 'no',
  'enable_captcha'               => 'no',
  'captcha_site_key'             => '',
  'captcha_secret_key'           => '',
  'admin_email'                  => get_option('admin_email'),
  'notification_subject'         => '[{site_name}] New inquiry — {product_name}',
  'enable_customer_confirmation' => 'yes',
  'confirmation_subject'         => __('We received your inquiry','whm-inquiry-button-for-woocommerce'),
  'from_name'                    => get_bloginfo('name'),
  'from_email'                   => get_option('admin_email'),
  'form_fields' => [
    'name'     => ['enabled'=>true,  'required'=>true,  'label'=>__('Full Name','whm-inquiry-button-for-woocommerce')],
    'email'    => ['enabled'=>true,  'required'=>true,  'label'=>__('Email Address','whm-inquiry-button-for-woocommerce')],
    'phone'    => ['enabled'=>true,  'required'=>false, 'label'=>__('Phone Number','whm-inquiry-button-for-woocommerce')],
    'company'  => ['enabled'=>false, 'required'=>false, 'label'=>__('Company','whm-inquiry-button-for-woocommerce')],
    'quantity' => ['enabled'=>true,  'required'=>false, 'label'=>__('Quantity','whm-inquiry-button-for-woocommerce')],
    'message'  => ['enabled'=>true,  'required'=>true,  'label'=>__('Message','whm-inquiry-button-for-woocommerce')],
  ],
  // Pro: custom fields
  'custom_fields'                => [],
  'enable_quote_cart'            => 'no',
  'quote_cart_page_id'           => 0,
  'quote_cart_button_text'       => __('Add to Quote Cart','whm-inquiry-button-for-woocommerce'),
  'enable_whatsapp'              => 'no',
  'whatsapp_number'              => '',
  'whatsapp_button_text'         => __('Ask on WhatsApp','whm-inquiry-button-for-woocommerce'),
  'whatsapp_message_template'    => 'Hello! I\'m interested in {product_name}: {product_url}',
  'global_hide_price'            => 'no',
  'price_hidden_text'            => __('Price on Request','whm-inquiry-button-for-woocommerce'),
  'enable_follow_up'             => 'no',
  'follow_up_days'               => 3,
  'follow_up_subject'            => __('Following up on your inquiry','whm-inquiry-button-for-woocommerce'),
  'enable_pdf_quote'             => 'no',
  'pdf_company_name'             => get_bloginfo('name'),
  'enable_webhook'               => 'no',
  'webhook_url'                  => '',
  'webhook_events'               => 'new_inquiry',
  'delete_data_on_uninstall'     => 'no',
  // Display options
  'hide_add_to_cart'             => 'no',
  'show_on_category_page'        => 'no',
  'hide_add_to_cart_category'    => 'no',
];

$settings = wp_parse_args($settings, $defaults);

// Deep-fix form_fields: if saved as empty or missing entries, restore defaults
if ( empty( $settings['form_fields'] ) ) {
    $settings['form_fields'] = $defaults['form_fields'];
} else {
    // Ensure all default fields exist (preserve saved values, add any missing)
    foreach ( $defaults['form_fields'] as $fk => $fv ) {
        if ( ! isset( $settings['form_fields'][ $fk ] ) ) {
            $settings['form_fields'][ $fk ] = $fv;
        }
    }
}

$is_pro = isset($license_manager) && $license_manager->is_premium();

// ── SVG icon helper ────────────────────────────────────────────────────────────
function wpib_svg($name) {
  $icons = [
    'settings'  => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
    'paint'     => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>',
    'form'      => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>',
    'email'     => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>',
    'star'      => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>',
    'wrench'    => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
    'lock'      => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>',
    'check'     => '<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>',
    'shop'      => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>',
    'puzzle'    => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z"/></svg>',
    'mail'      => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>',
    'chat'      => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>',
    'user'      => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>',
    'whatsapp'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>',
    'cart'      => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
    'link'      => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>',
    'tag'       => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>',
  ];
  return $icons[$name] ?? '';
}

// ── Toggle switch helper ───────────────────────────────────────────────────────
function wpib_toggle($name, $val, $label, $desc='') {
  $chk = ('yes'===$val) ? 'checked' : '';
  echo '<div class="wpib-toggle-row">';
  echo '<div class="wpib-toggle-info"><strong>'.esc_html($label).'</strong>';
  if ($desc) echo '<span>'.esc_html($desc).'</span>';
  echo '</div>';
  echo '<label class="wpib-sw"><input type="checkbox" name="wpib_settings['.esc_attr($name).']" value="yes" '.esc_attr($chk).'><span class="wpib-sw-track"></span></label>';
  echo '</div>';
}

// ── Field label helper ─────────────────────────────────────────────────────────
function wpib_label($text, $for='') {
  echo '<div class="wpib-label"'.($for?' for="'.esc_attr($for).'"':'').'>'.esc_html($text).'</div>';
}
?>
<div class="wrap wpib-wrap">

  <div class="wpib-ph">
    <div>
      <h1>
        <span class="wpib-ph-icon"><?php echo wp_kses( wpib_svg('settings'), wpib_allowed_svg_tags() ); ?></span>
        <?php esc_html_e('Settings','whm-inquiry-button-for-woocommerce'); ?>
      </h1>
      <p><?php esc_html_e('Configure your inquiry button, form, emails, and Pro features.','whm-inquiry-button-for-woocommerce'); ?></p>
    </div>
    <div class="wpib-ph-actions">
      <button class="wpib-btn wpib-btn--primary wpib-btn--lg" id="wpib-save-top">
        <?php echo wp_kses( wpib_svg('check'), wpib_allowed_svg_tags() ); ?>
        <?php esc_html_e('Save Settings','whm-inquiry-button-for-woocommerce'); ?>
      </button>
    </div>
  </div>

  <div id="wpib-notice" style="display:none"></div>

  <!-- Tabs -->
  <div class="wpib-tabs" id="wpib-nav">
    <a class="wpib-tab active" data-tab="general"><?php echo wp_kses( wpib_svg('settings'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('General','whm-inquiry-button-for-woocommerce'); ?></a>
    <a class="wpib-tab" data-tab="button"><?php echo wp_kses( wpib_svg('paint'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Button','whm-inquiry-button-for-woocommerce'); ?></a>
    <a class="wpib-tab" data-tab="form"><?php echo wp_kses( wpib_svg('form'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Form & Fields','whm-inquiry-button-for-woocommerce'); ?></a>
    <a class="wpib-tab" data-tab="email"><?php echo wp_kses( wpib_svg('email'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Emails','whm-inquiry-button-for-woocommerce'); ?></a>

    <a class="wpib-tab" data-tab="advanced"><?php echo wp_kses( wpib_svg('wrench'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Advanced','whm-inquiry-button-for-woocommerce'); ?></a>
  </div>

  <form id="wpib-form">
    <?php wp_nonce_field('wpib_admin_nonce','wpib_nonce'); ?>

    <!-- ═══ GENERAL ══════════════════════════════════════════════ -->
    <div class="wpib-panel active" data-tab="general">
      <div class="g2">

        <div class="wpib-card">
          <h2><?php echo wp_kses( wpib_svg('shop'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Product Types','whm-inquiry-button-for-woocommerce'); ?></h2>
          <?php wpib_toggle('enable_for_simple',   $settings['enable_for_simple'],   'Simple Products',   'Show the inquiry button on simple product pages.'); ?>
          <?php wpib_toggle('enable_for_variable', $settings['enable_for_variable'], 'Variable Products', 'Show on products with variations.'); ?>
          <?php wpib_toggle('enable_for_grouped',  $settings['enable_for_grouped'],  'Grouped Products',  'Show on grouped product pages.'); ?>
          <?php wpib_toggle('enable_for_external', $settings['enable_for_external'], 'External Products', 'Show on affiliate/external products.'); ?>
        </div>

        <div class="wpib-card">
          <h2><?php echo wp_kses( wpib_svg('shop'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Display Options','whm-inquiry-button-for-woocommerce'); ?></h2>

          <?php wpib_toggle(
            'hide_add_to_cart',
            $settings['hide_add_to_cart'],
            'Hide "Add to Cart" Button',
            'Replace the WooCommerce Add to Cart button with the inquiry button on product pages. Enabled by default.'
          ); ?>

          <?php wpib_toggle(
            'show_on_category_page',
            $settings['show_on_category_page'],
            'Show Button on Category/Shop Pages',
            'Also display the inquiry button on product archive and category listing pages.'
          ); ?>

          <?php wpib_toggle(
            'hide_add_to_cart_category',
            $settings['hide_add_to_cart_category'],
            'Hide "Add to Cart" on Category Pages Too',
            'When the button is shown on category pages, also hide the Add to Cart button there.'
          ); ?>
        </div>

        <div class="wpib-card">
          <h2><?php echo wp_kses( wpib_svg('lock'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Access & Security','whm-inquiry-button-for-woocommerce'); ?></h2>
          <?php wpib_toggle('require_login', $settings['require_login'], 'Require Login', 'Only logged-in customers can submit inquiries.'); ?>
          <?php wpib_toggle('enable_captcha', $settings['enable_captcha'], 'reCAPTCHA v3', 'Invisible spam protection — requires Pro license.'); ?>
          <?php if ($is_pro): ?>
          <div id="captcha-fields" style="margin-top:14px;<?php echo 'yes'!==$settings['enable_captcha']?'display:none':''; ?>">
            <div style="margin-bottom:14px">
              <?php wpib_label('Site Key'); ?>
              <input type="text" name="wpib_settings[captcha_site_key]" value="<?php echo esc_attr($settings['captcha_site_key']); ?>" class="large-text wpib-mono" />
            </div>
            <div>
              <?php wpib_label('Secret Key'); ?>
              <input type="password" name="wpib_settings[captcha_secret_key]" value="<?php echo esc_attr($settings['captcha_secret_key']); ?>" class="large-text wpib-mono" />
            </div>
          </div>
          <?php endif; ?>
        </div>

        <div class="wpib-card">
          <h2><?php echo wp_kses( wpib_svg('check'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Success Message','whm-inquiry-button-for-woocommerce'); ?></h2>
          <?php wpib_label('Shown after successful submission'); ?>
          <textarea name="wpib_settings[success_message]" rows="3" style="width:100%"><?php echo esc_textarea($settings['success_message']); ?></textarea>
          <p class="wpib-hint">Tags: {product_name}, {customer_name}, {site_name}</p>
        </div>

      </div>
    </div>

    <!-- ═══ BUTTON ════════════════════════════════════════════════ -->
    <div class="wpib-panel" data-tab="button">

      <!-- ── MAIN INQUIRY BUTTON ───────────────────────────────────────── -->
      <div class="wpib-card gcol2" style="margin-bottom:18px">
        <div class="wpib-card-head">
          <h2 style="margin-bottom:0!important;display:flex;align-items:center;gap:8px">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--indigo-d)"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
            Inquiry Button
          </h2>
          <!-- Live preview pill -->
          <button id="wpib-preview-btn" type="button"
            style="background:<?php echo esc_attr($settings['button_color']); ?>;color:<?php echo esc_attr($settings['button_text_color']); ?>;border:none;padding:9px 18px;border-radius:7px;font-weight:700;font-size:13px;cursor:default;font-family:inherit;display:inline-flex;align-items:center;gap:7px;pointer-events:none">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
            <?php echo esc_html($settings['button_text']); ?>
          </button>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:16px;align-items:start">

          <div>
            <?php wpib_label('Button Label'); ?>
            <input id="wpib-btn-label" type="text" name="wpib_settings[button_text]" value="<?php echo esc_attr($settings['button_text']); ?>" style="width:100%" />
          </div>

          <div>
            <?php wpib_label('Position'); ?>
            <select name="wpib_settings[button_position]" style="width:100%">
              <?php foreach([
                'after_add_to_cart'    => 'After Add to Cart',
                'before_add_to_cart'   => 'Before Add to Cart',
                'after_product_meta'   => 'After Product Meta',
                'after_product_summary'=> 'After Summary',
                'after_product_tabs'   => 'After Tabs',
              ] as $v=>$l): ?>
              <option value="<?php echo esc_html( $v ); ?>" <?php selected($settings['button_position']??'after_add_to_cart',$v); ?>><?php echo esc_html( $l ); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <?php wpib_label('Style'); ?>
            <select name="wpib_settings[button_style]" style="width:100%">
              <option value="filled"  <?php selected($settings['button_style']??'filled','filled'); ?>>Filled</option>
              <option value="outline" <?php selected($settings['button_style']??'filled','outline'); ?>>Outline</option>
              <option value="pill"    <?php selected($settings['button_style']??'filled','pill'); ?>>Pill</option>
              <option value="ghost"   <?php selected($settings['button_style']??'filled','ghost'); ?>>Ghost</option>
            </select>
          </div>

          <div>
            <?php wpib_label('Size'); ?>
            <select name="wpib_settings[button_size]" style="width:100%">
              <option value="small"  <?php selected($settings['button_size']??'medium','small'); ?>>Small</option>
              <option value="medium" <?php selected($settings['button_size']??'medium','medium'); ?>>Medium</option>
              <option value="large"  <?php selected($settings['button_size']??'medium','large'); ?>>Large</option>
              <option value="full"   <?php selected($settings['button_size']??'medium','full'); ?>>Full Width</option>
            </select>
          </div>

        </div>

        <div style="display:flex;gap:28px;margin-top:18px;padding-top:18px;border-top:1px solid var(--b0);align-items:flex-start">
          <div>
            <?php wpib_label('Background Color'); ?>
            <div class="wpib-color-row">
              <div class="wpib-native-color-wrap">
              <input type="color" id="btn-color" value="<?php echo esc_attr($settings['button_color'] ?? '#6366f1'); ?>"
                onchange="document.getElementById('btn-color_hex').value=this.value;document.getElementById('btn-color_hidden').value=this.value;"
                style="width:40px;height:40px;padding:2px;border:1.5px solid var(--b2);border-radius:8px;cursor:pointer;background:none;flex-shrink:0" />
              <input type="text" id="btn-color_hex" value="<?php echo esc_attr($settings['button_color'] ?? '#6366f1'); ?>"
                maxlength="7" placeholder="#000000"
                oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value)){document.getElementById('btn-color').value=this.value;document.getElementById('btn-color_hidden').value=this.value;}"
                style="width:88px;font-family:var(--font-mono);font-size:12.5px;padding:9px 10px;border:1.5px solid var(--b2);border-radius:var(--r2);text-transform:uppercase" />
              <input type="hidden" id="btn-color_hidden" name="wpib_settings[button_color]" value="<?php echo esc_attr($settings['button_color'] ?? '#6366f1'); ?>" />
            </div>
            </div>
          </div>
          <div>
            <?php wpib_label('Text Color'); ?>
            <div class="wpib-color-row">
              <div class="wpib-native-color-wrap">
              <input type="color" id="btn-txt-color" value="<?php echo esc_attr($settings['button_text_color'] ?? '#ffffff'); ?>"
                onchange="document.getElementById('btn-txt-color_hex').value=this.value;document.getElementById('btn-txt-color_hidden').value=this.value;"
                style="width:40px;height:40px;padding:2px;border:1.5px solid var(--b2);border-radius:8px;cursor:pointer;background:none;flex-shrink:0" />
              <input type="text" id="btn-txt-color_hex" value="<?php echo esc_attr($settings['button_text_color'] ?? '#ffffff'); ?>"
                maxlength="7" placeholder="#000000"
                oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value)){document.getElementById('btn-txt-color').value=this.value;document.getElementById('btn-txt-color_hidden').value=this.value;}"
                style="width:88px;font-family:var(--font-mono);font-size:12.5px;padding:9px 10px;border:1.5px solid var(--b2);border-radius:var(--r2);text-transform:uppercase" />
              <input type="hidden" id="btn-txt-color_hidden" name="wpib_settings[button_text_color]" value="<?php echo esc_attr($settings['button_text_color'] ?? '#ffffff'); ?>" />
            </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ── WHATSAPP BUTTON ───────────────────────────────────────────── -->
      <?php if ($is_pro): ?>
      <div class="g2">
        <div class="wpib-card">
          <div class="wpib-card-head">
            <h2 style="margin-bottom:0!important;display:flex;align-items:center;gap:8px">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="#25d366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.079.535 4.037 1.475 5.739L0 24l6.305-1.654A11.945 11.945 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 22c-1.905 0-3.692-.524-5.22-1.432l-.375-.225-3.875.929.93-3.875-.224-.375A9.956 9.956 0 012 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z"/></svg>
              WhatsApp Button
              <span class="wpib-badge wpib-badge-pro">Pro</span>
            </h2>
            <!-- Live Preview -->
            <div id="wpib-preview-wa"
              style="display:inline-flex;align-items:center;gap:7px;background:<?php echo esc_attr($settings['whatsapp_color'] ?? '#25d366'); ?>;color:<?php echo esc_attr($settings['whatsapp_text_color'] ?? '#ffffff'); ?>;padding:7px 14px;border-radius:7px;font-size:12.5px;font-weight:700;pointer-events:none">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.079.535 4.037 1.475 5.739L0 24l6.305-1.654A11.945 11.945 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 22c-1.905 0-3.692-.524-5.22-1.432l-.375-.225-3.875.929.93-3.875-.224-.375A9.956 9.956 0 012 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z"/></svg>
              <span id="wpib-preview-wa-txt"><?php echo esc_html($settings['whatsapp_button_text'] ?? 'Ask on WhatsApp'); ?></span>
            </div>
          </div>

          <?php wpib_toggle('enable_whatsapp', $settings['enable_whatsapp']??'no', 'Enable WhatsApp Button', 'Show a WhatsApp button alongside the inquiry button.'); ?>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:14px">
            <div>
              <?php wpib_label('Button Label'); ?>
              <input type="text" name="wpib_settings[whatsapp_button_text]"
                value="<?php echo esc_attr($settings['whatsapp_button_text'] ?? 'Ask on WhatsApp'); ?>"
                style="width:100%" />
            </div>
            <div>
              <?php wpib_label('Phone Number'); ?>
              <input type="text" name="wpib_settings[whatsapp_number]"
                value="<?php echo esc_attr($settings['whatsapp_number'] ?? ''); ?>"
                class="wpib-mono" placeholder="+1234567890" style="width:100%" />
              <p class="wpib-hint">Include country code. e.g. +1 555 123 4567</p>
            </div>
          </div>
          <div style="margin-top:12px">
            <?php wpib_label('Message Template'); ?>
            <textarea name="wpib_settings[whatsapp_message_template]" rows="2" style="width:100%"><?php echo esc_textarea($settings['whatsapp_message_template'] ?? "Hello! I'm interested in {product_name}: {product_url}"); ?></textarea>
            <p class="wpib-hint">Tags: {product_name}, {product_url}, {product_price}</p>
          </div>

          <div style="display:flex;gap:28px;margin-top:16px;padding-top:16px;border-top:1px solid var(--b0)">
            <div>
              <?php wpib_label('Background Color'); ?>
              <div class="wpib-native-color-wrap">
              <input type="color" id="wa-color" value="<?php echo esc_attr($settings['whatsapp_color'] ?? '#25d366'); ?>"
                onchange="document.getElementById('wa-color_hex').value=this.value;document.getElementById('wa-color_hidden').value=this.value;"
                style="width:40px;height:40px;padding:2px;border:1.5px solid var(--b2);border-radius:8px;cursor:pointer;background:none;flex-shrink:0" />
              <input type="text" id="wa-color_hex" value="<?php echo esc_attr($settings['whatsapp_color'] ?? '#25d366'); ?>"
                maxlength="7" placeholder="#000000"
                oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value)){document.getElementById('wa-color').value=this.value;document.getElementById('wa-color_hidden').value=this.value;}"
                style="width:88px;font-family:var(--font-mono);font-size:12.5px;padding:9px 10px;border:1.5px solid var(--b2);border-radius:var(--r2);text-transform:uppercase" />
              <input type="hidden" id="wa-color_hidden" name="wpib_settings[whatsapp_color]" value="<?php echo esc_attr($settings['whatsapp_color'] ?? '#25d366'); ?>" />
            </div>
            </div>
            <div>
              <?php wpib_label('Text Color'); ?>
              <div class="wpib-native-color-wrap">
              <input type="color" id="wa-txt-color" value="<?php echo esc_attr($settings['whatsapp_text_color'] ?? '#ffffff'); ?>"
                onchange="document.getElementById('wa-txt-color_hex').value=this.value;document.getElementById('wa-txt-color_hidden').value=this.value;"
                style="width:40px;height:40px;padding:2px;border:1.5px solid var(--b2);border-radius:8px;cursor:pointer;background:none;flex-shrink:0" />
              <input type="text" id="wa-txt-color_hex" value="<?php echo esc_attr($settings['whatsapp_text_color'] ?? '#ffffff'); ?>"
                maxlength="7" placeholder="#000000"
                oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value)){document.getElementById('wa-txt-color').value=this.value;document.getElementById('wa-txt-color_hidden').value=this.value;}"
                style="width:88px;font-family:var(--font-mono);font-size:12.5px;padding:9px 10px;border:1.5px solid var(--b2);border-radius:var(--r2);text-transform:uppercase" />
              <input type="hidden" id="wa-txt-color_hidden" name="wpib_settings[whatsapp_text_color]" value="<?php echo esc_attr($settings['whatsapp_text_color'] ?? '#ffffff'); ?>" />
            </div>
            </div>
          </div>
        </div>

        <!-- ── QUOTE CART BUTTON ───────────────────────────────────────── -->
        <div class="wpib-card">
          <div class="wpib-card-head">
            <h2 style="margin-bottom:0!important;display:flex;align-items:center;gap:8px">
              <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--indigo-d)"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272"/></svg>
              Quote Cart Button
              <span class="wpib-badge wpib-badge-pro">Pro</span>
            </h2>
            <!-- Live Preview -->
            <?php
            $qc_bg  = $settings['quote_cart_color']      ?? 'transparent';
            $qc_clr = $settings['quote_cart_text_color'] ?? $settings['button_color'] ?? '#6366f1';
            $qc_border = ($qc_bg === 'transparent' || $qc_bg === '') ? $qc_clr : $qc_bg;
            ?>
            <div id="wpib-preview-qc"
              style="display:inline-flex;align-items:center;gap:7px;background:<?php echo esc_attr($qc_bg); ?>;color:<?php echo esc_attr($qc_clr); ?>;border:1.5px solid <?php echo esc_attr($qc_border); ?>;padding:7px 14px;border-radius:7px;font-size:12.5px;font-weight:700;pointer-events:none">
              <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272"/></svg>
              <span id="wpib-preview-qc-txt"><?php echo esc_html($settings['quote_cart_button_text'] ?? 'Add to Quote Cart'); ?></span>
            </div>
          </div>

          <?php wpib_toggle('enable_quote_cart', $settings['enable_quote_cart']??'no', 'Enable Quote Cart Button', 'Let customers add multiple products and submit one bulk inquiry.'); ?>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:14px">
            <div>
              <?php wpib_label('Button Label'); ?>
              <input type="text" name="wpib_settings[quote_cart_button_text]"
                value="<?php echo esc_attr($settings['quote_cart_button_text'] ?? 'Add to Quote Cart'); ?>"
                style="width:100%" />
            </div>
            <div>
              <?php wpib_label('Cart Page'); ?>
              <?php
              $pages = get_pages();
              $qpage = $settings['quote_cart_page_id'] ?? 0;
              ?>
              <select name="wpib_settings[quote_cart_page_id]" style="width:100%">
                <option value="">— Auto-create on save —</option>
                <?php foreach ($pages as $pg): ?>
                <option value="<?php echo absint( $pg->ID ); ?>" <?php selected($qpage, $pg->ID); ?>><?php echo esc_html($pg->post_title); ?></option>
                <?php endforeach; ?>
              </select>
              <p class="wpib-hint">Page with <code>[product_quote_cart]</code> shortcode. Leave blank to auto-create.</p>
            </div>
          </div>

          <div style="display:flex;gap:28px;margin-top:16px;padding-top:16px;border-top:1px solid var(--b0)">
            <div>
              <?php wpib_label('Background Color'); ?>
              <div class="wpib-native-color-wrap">
              <input type="color" id="qc-color" value="<?php echo esc_attr($settings['quote_cart_color'] ?? 'transparent'); ?>"
                onchange="document.getElementById('qc-color_hex').value=this.value;document.getElementById('qc-color_hidden').value=this.value;"
                style="width:40px;height:40px;padding:2px;border:1.5px solid var(--b2);border-radius:8px;cursor:pointer;background:none;flex-shrink:0" />
              <input type="text" id="qc-color_hex" value="<?php echo esc_attr($settings['quote_cart_color'] ?? 'transparent'); ?>"
                maxlength="7" placeholder="#000000"
                oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value)){document.getElementById('qc-color').value=this.value;document.getElementById('qc-color_hidden').value=this.value;}"
                style="width:88px;font-family:var(--font-mono);font-size:12.5px;padding:9px 10px;border:1.5px solid var(--b2);border-radius:var(--r2);text-transform:uppercase" />
              <input type="hidden" id="qc-color_hidden" name="wpib_settings[quote_cart_color]" value="<?php echo esc_attr($settings['quote_cart_color'] ?? 'transparent'); ?>" />
            </div>
            </div>
            <div>
              <?php wpib_label('Text Color'); ?>
              <div class="wpib-native-color-wrap">
              <input type="color" id="qc-txt-color" value="<?php echo esc_attr($settings['quote_cart_text_color'] ?? $settings['button_color'] ?? '#6366f1'); ?>"
                onchange="document.getElementById('qc-txt-color_hex').value=this.value;document.getElementById('qc-txt-color_hidden').value=this.value;"
                style="width:40px;height:40px;padding:2px;border:1.5px solid var(--b2);border-radius:8px;cursor:pointer;background:none;flex-shrink:0" />
              <input type="text" id="qc-txt-color_hex" value="<?php echo esc_attr($settings['quote_cart_text_color'] ?? $settings['button_color'] ?? '#6366f1'); ?>"
                maxlength="7" placeholder="#000000"
                oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value)){document.getElementById('qc-txt-color').value=this.value;document.getElementById('qc-txt-color_hidden').value=this.value;}"
                style="width:88px;font-family:var(--font-mono);font-size:12.5px;padding:9px 10px;border:1.5px solid var(--b2);border-radius:var(--r2);text-transform:uppercase" />
              <input type="hidden" id="qc-txt-color_hidden" name="wpib_settings[quote_cart_text_color]" value="<?php echo esc_attr($settings['quote_cart_text_color'] ?? $settings['button_color'] ?? '#6366f1'); ?>" />
            </div>
            </div>
          </div>
        </div>
      </div>

      <?php else: ?>
      <div class="wpib-card">
        <div class="wpib-pro-lock">
          <div style="margin-bottom:8px;color:var(--indigo-d)"><?php echo wp_kses( wpib_svg('lock'), wpib_allowed_svg_tags() ); ?></div>
          <div class="wpib-pro-lock__title">WhatsApp & Quote Cart Buttons</div>
          <div class="wpib-pro-lock__text">Add WhatsApp and multi-product quote cart buttons to every product page. Unlock with Pro.</div>
          <a href="<?php echo esc_url( admin_url('admin.php?page=wpib-license') ); ?>" class="wpib-btn wpib-btn--primary">Activate License</a>
        </div>
      </div>
      <?php endif; ?>

    </div>

    <!-- ═══ FORM & FIELDS ════════════════════════════════════════ -->
    <div class="wpib-panel" data-tab="form">
      <div class="g2">

        <div class="wpib-card">
          <h2><?php echo wp_kses( wpib_svg('form'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Form Header','whm-inquiry-button-for-woocommerce'); ?></h2>
          <div style="margin-bottom:16px">
            <?php wpib_label('Form Title'); ?>
            <input type="text" name="wpib_settings[form_title]" value="<?php echo esc_attr($settings['form_title']); ?>" class="large-text" />
          </div>
          <div>
            <?php wpib_label('Subtitle (optional)'); ?>
            <input type="text" name="wpib_settings[form_subtitle]" value="<?php echo esc_attr($settings['form_subtitle']??''); ?>" class="large-text" />
          </div>
        </div>

        <!-- Form Fields — toggle switches instead of checkboxes -->
        <div class="wpib-card">
          <h2><?php echo wp_kses( wpib_svg('puzzle'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Form Fields','whm-inquiry-button-for-woocommerce'); ?></h2>
          <p class="wpib-hint" style="margin-bottom:16px"><?php esc_html_e('Toggle fields on/off and mark them as required.','whm-inquiry-button-for-woocommerce'); ?></p>

          <!-- Header row -->
          <div style="display:grid;grid-template-columns:1fr auto 200px;gap:12px;padding:0 0 8px;border-bottom:1px solid var(--b1)">
            <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--t3)">Field</div>
            <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--t3);text-align:center">Active</div>
            <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--t3)">Label</div>
          </div>

          <div style="display:flex;flex-direction:column;gap:0">
            <?php foreach ($settings['form_fields'] as $fk => $f):
              $enabled = !empty($f['enabled']);
              $label   = $f['label'] ?? ucfirst($fk);
            ?>
            <div style="display:grid;grid-template-columns:1fr auto 200px;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--b0)">

              <!-- Field name + required badge if field is enabled -->
              <div style="font-size:13px;font-weight:600;color:var(--t1)">
                <?php echo esc_html(ucfirst($fk)); ?>
                <?php if (!empty($f['required'])): ?>
                <span style="font-size:9.5px;font-weight:700;color:var(--rose);background:#fff0f3;padding:1px 6px;border-radius:999px;border:1px solid #fecdd3;margin-left:4px">Required</span>
                <?php endif; ?>
                <!-- Keep required value in hidden field so it persists -->
                <input type="hidden" name="wpib_settings[form_fields][<?php echo esc_attr($fk); ?>][required]" value="<?php echo !empty($f['required']) ? '1' : '0'; ?>" />
              </div>

              <!-- Active toggle only -->
              <div style="display:flex;justify-content:center">
                <label class="wpib-sw">
                  <input type="checkbox" name="wpib_settings[form_fields][<?php echo esc_attr($fk); ?>][enabled]" value="1" <?php checked($enabled); ?>>
                  <span class="wpib-sw-track"></span>
                </label>
              </div>

              <!-- Label input -->
              <input type="text"
                name="wpib_settings[form_fields][<?php echo esc_attr($fk); ?>][label]"
                value="<?php echo esc_attr($label); ?>"
                style="width:100%" />

            </div>
            <?php endforeach; ?>
          </div>
        </div>

      </div>

        <!-- Custom Fields (Pro) -->
        <div class="wpib-card gcol2">
          <div class="wpib-card-head">
            <h2 style="margin-bottom:0!important;display:flex;align-items:center;gap:8px">
              <?php echo wp_kses( wpib_svg('puzzle'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Custom Fields','whm-inquiry-button-for-woocommerce'); ?>
              <span class="wpib-badge wpib-badge-pro">Pro</span>
            </h2>
            <?php if ($is_pro): ?>
            <button type="button" id="wpib-add-custom-field" class="wpib-btn wpib-btn--ghost wpib-btn--sm" style="display:inline-flex;align-items:center;gap:5px">
              <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
              Add Field
            </button>
            <?php endif; ?>
          </div>

          <?php if (!$is_pro): ?>
          <div class="wpib-pro-lock" style="margin:0">
            <div style="margin-bottom:8px;color:var(--indigo-d)"><?php echo wp_kses( wpib_svg('lock'), wpib_allowed_svg_tags() ); ?></div>
            <div class="wpib-pro-lock__title">Pro Feature</div>
            <div class="wpib-pro-lock__text">Add unlimited custom fields to your inquiry form — text, textarea, select, checkbox, or date.</div>
            <a href="<?php echo esc_url( admin_url('admin.php?page=wpib-license') ); ?>" class="wpib-btn wpib-btn--primary wpib-btn--sm">Activate License</a>
          </div>
          <?php else: ?>

          <div id="wpib-custom-fields-list">
            <?php
            $custom_fields = $settings['custom_fields'] ?? [];
            if (empty($custom_fields)): ?>
            <div id="wpib-no-custom-fields" style="text-align:center;padding:28px;color:var(--t3);font-size:13px;border:1.5px dashed var(--b2);border-radius:var(--r4)">
              <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 8px;display:block;opacity:.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
              No custom fields yet. Click "Add Field" to create one.
            </div>
            <?php else:
            foreach ($custom_fields as $idx => $cf): ?>
            <div class="wpib-cf-row" data-idx="<?php echo esc_html( $idx ); ?>" style="display:grid;grid-template-columns:1fr 140px 120px auto;gap:10px;align-items:center;padding:10px 0;border-bottom:1px solid var(--b0)">
              <input type="text" name="wpib_settings[custom_fields][<?php echo esc_html( $idx ); ?>][label]" value="<?php echo esc_attr($cf['label'] ?? ''); ?>" placeholder="Field Label" />
              <select name="wpib_settings[custom_fields][<?php echo esc_html( $idx ); ?>][type]" style="width:100%">
                <?php foreach(['text'=>'Text','textarea'=>'Textarea','select'=>'Dropdown','checkbox'=>'Checkbox','date'=>'Date'] as $v=>$l): ?>
                <option value="<?php echo esc_html( $v ); ?>" <?php selected($cf['type']??'text',$v); ?>><?php echo esc_html( $l ); ?></option>
                <?php endforeach; ?>
              </select>
              <label class="wpib-sw" title="Required">
                <input type="checkbox" name="wpib_settings[custom_fields][<?php echo esc_html( $idx ); ?>][required]" value="1" <?php checked(!empty($cf['required'])); ?>>
                <span class="wpib-sw-track"></span>
              </label>
              <button type="button" class="wpib-btn wpib-btn--danger wpib-btn--sm wpib-remove-cf" title="Remove">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
              </button>
            </div>
            <?php endforeach;
            endif; ?>
          </div>

          <!-- Template row (hidden, cloned by JS) -->
          <div id="wpib-cf-template" style="display:none">
            <div class="wpib-cf-row" style="display:grid;grid-template-columns:1fr 140px 120px auto;gap:10px;align-items:center;padding:10px 0;border-bottom:1px solid var(--b0)">
              <input type="text" class="cf-label-input" placeholder="Field Label" />
              <select class="cf-type-input" style="width:100%">
                <option value="text">Text</option>
                <option value="textarea">Textarea</option>
                <option value="select">Dropdown</option>
                <option value="checkbox">Checkbox</option>
                <option value="date">Date</option>
              </select>
              <label class="wpib-sw" title="Required">
                <input type="checkbox" class="cf-required-input" value="1">
                <span class="wpib-sw-track"></span>
              </label>
              <button type="button" class="wpib-btn wpib-btn--danger wpib-btn--sm wpib-remove-cf" title="Remove">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
              </button>
            </div>
          </div>

          <p class="wpib-hint" style="margin-top:12px">Label + type define the field. Toggle "Req" to mark it required. Options for Dropdown: add comma-separated values in the label (e.g. "Size: S,M,L,XL").</p>

          <?php endif; /* is_pro */ ?>
        </div>

    </div><!-- .g2 -->
    </div>

    <!-- ═══ EMAILS ════════════════════════════════════════════════ -->
    <div class="wpib-panel" data-tab="email">
      <div class="g2">

        <div class="wpib-card">
          <h2><?php echo wp_kses( wpib_svg('mail'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Sender Identity','whm-inquiry-button-for-woocommerce'); ?></h2>
          <div style="margin-bottom:16px">
            <?php wpib_label('From Name'); ?>
            <input type="text" name="wpib_settings[from_name]" value="<?php echo esc_attr($settings['from_name']); ?>" class="regular-text" />
          </div>
          <div>
            <?php wpib_label('From Email'); ?>
            <input type="email" name="wpib_settings[from_email]" value="<?php echo esc_attr($settings['from_email']); ?>" class="regular-text" />
          </div>
        </div>

        <div class="wpib-card">
          <h2><?php echo wp_kses( wpib_svg('email'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Admin Notification','whm-inquiry-button-for-woocommerce'); ?></h2>
          <div style="margin-bottom:16px">
            <?php wpib_label('Notify Email(s)'); ?>
            <input type="email" name="wpib_settings[admin_email]" value="<?php echo esc_attr($settings['admin_email']); ?>" class="large-text" />
            <p class="wpib-hint">Comma-separate multiple addresses.</p>
          </div>
          <div>
            <?php wpib_label('Subject Line'); ?>
            <input type="text" name="wpib_settings[notification_subject]" value="<?php echo esc_attr($settings['notification_subject']); ?>" class="large-text" />
            <p class="wpib-hint">Tags: {site_name}, {product_name}, {customer_name}</p>
          </div>
        </div>

        <div class="wpib-card">
          <h2><?php echo wp_kses( wpib_svg('user'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Customer Confirmation','whm-inquiry-button-for-woocommerce'); ?></h2>
          <?php wpib_toggle('enable_customer_confirmation', $settings['enable_customer_confirmation'], 'Send Confirmation Email', 'Auto-send a confirmation to the customer after submission.'); ?>
          <div style="margin-top:16px">
            <?php wpib_label('Confirmation Subject'); ?>
            <input type="text" name="wpib_settings[confirmation_subject]" value="<?php echo esc_attr($settings['confirmation_subject']); ?>" class="large-text" />
          </div>
        </div>

      </div>
    </div>

    <!-- ═══ PRO ════════════════════════════════════════════════════ -->
    <div class="wpib-panel" data-tab="pro">
      <?php if (!$is_pro): ?>
      <div class="wpib-pro-lock" style="margin-bottom:22px">
        <div style="margin-bottom:10px"><?php echo wp_kses( wpib_svg('lock'), wpib_allowed_svg_tags() ); ?></div>
        <div class="wpib-pro-lock__title"><?php esc_html_e('Pro License Required','whm-inquiry-button-for-woocommerce'); ?></div>
        <div class="wpib-pro-lock__text"><?php esc_html_e('Activate your license to unlock all Pro features.','whm-inquiry-button-for-woocommerce'); ?></div>
        <a href="<?php echo esc_url( admin_url('admin.php?page=wpib-license') ); ?>" class="wpib-btn wpib-btn--primary"><?php esc_html_e('Activate License','whm-inquiry-button-for-woocommerce'); ?></a>
      </div>
      <?php endif; ?>

      <div<?php echo !$is_pro ? ' style="opacity:.38;pointer-events:none;user-select:none"' : ''; ?>>
      <div class="g2">

        <div class="wpib-card">
          <div class="wpib-card-head">
            <h2 style="margin-bottom:0!important"><?php echo wp_kses( wpib_svg('cart'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Quote Cart','whm-inquiry-button-for-woocommerce'); ?></h2>
            <span class="wpib-badge wpib-badge-pro">Pro</span>
          </div>
          <?php wpib_toggle('enable_quote_cart',$settings['enable_quote_cart'],'Enable Multi-Product Quote Cart','Let customers add multiple products and submit one bulk inquiry.'); ?>
          <div style="margin-top:14px">
            <?php wpib_label('"Add to Quote" Button Text'); ?>
            <input type="text" name="wpib_settings[quote_cart_button_text]" value="<?php echo esc_attr($settings['quote_cart_button_text']); ?>" class="regular-text" />
          </div>
          <div style="margin-top:14px">
            <?php wpib_label('Quote Cart Page'); ?>
            <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_dropdown_pages() output is escaped by WP core
            wp_dropdown_pages(['name'=>'wpib_settings[quote_cart_page_id]','selected'=>esc_attr($settings['quote_cart_page_id']),'show_option_none'=>'— Select Page —','option_none_value'=>'0']); ?>
          </div>
        </div>

        <div class="wpib-card">
          <div class="wpib-card-head">
            <h2 style="margin-bottom:0!important"><?php echo wp_kses( wpib_svg('whatsapp'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('WhatsApp Button','whm-inquiry-button-for-woocommerce'); ?></h2>
            <span class="wpib-badge wpib-badge-pro">Pro</span>
          </div>
          <?php wpib_toggle('enable_whatsapp',$settings['enable_whatsapp'],'Enable WhatsApp Button','Show a WhatsApp button alongside the inquiry button.'); ?>
          <div style="margin-top:14px">
            <?php wpib_label('WhatsApp Number'); ?>
            <input type="text" name="wpib_settings[whatsapp_number]" value="<?php echo esc_attr($settings['whatsapp_number']); ?>" class="regular-text wpib-mono" placeholder="+1234567890" />
          </div>
          <div style="margin-top:14px">
            <?php wpib_label('Button Label'); ?>
            <input type="text" name="wpib_settings[whatsapp_button_text]" value="<?php echo esc_attr($settings['whatsapp_button_text']); ?>" class="regular-text" />
          </div>
          <div style="margin-top:14px">
            <?php wpib_label('Message Template'); ?>
            <textarea name="wpib_settings[whatsapp_message_template]" rows="2" style="width:100%"><?php echo esc_textarea($settings['whatsapp_message_template']); ?></textarea>
            <p class="wpib-hint">Tags: {product_name}, {product_url}, {product_price}</p>
          </div>
        </div>

        <div class="wpib-card">
          <div class="wpib-card-head">
            <h2 style="margin-bottom:0!important"><?php echo wp_kses( wpib_svg('tag'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Price Hiding','whm-inquiry-button-for-woocommerce'); ?></h2>
            <span class="wpib-badge wpib-badge-pro">Pro</span>
          </div>
          <?php wpib_toggle('global_hide_price',$settings['global_hide_price'],'Hide All Prices Globally','Replace all prices with custom "price on request" text.'); ?>
          <div style="margin-top:14px">
            <?php wpib_label('Hidden Price Text'); ?>
            <input type="text" name="wpib_settings[price_hidden_text]" value="<?php echo esc_attr($settings['price_hidden_text']); ?>" class="regular-text" />
          </div>
        </div>

        <div class="wpib-card">
          <div class="wpib-card-head">
            <h2 style="margin-bottom:0!important"><?php echo wp_kses( wpib_svg('link'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Webhooks','whm-inquiry-button-for-woocommerce'); ?></h2>
            <span class="wpib-badge wpib-badge-pro">Pro</span>
          </div>
          <?php wpib_toggle('enable_webhook',$settings['enable_webhook'],'Enable Webhooks','POST inquiry data to an external URL on trigger events.'); ?>
          <div style="margin-top:14px">
            <?php wpib_label('Webhook URL'); ?>
            <input type="url" name="wpib_settings[webhook_url]" value="<?php echo esc_attr($settings['webhook_url']); ?>" class="large-text wpib-mono" placeholder="https://hooks.zapier.com/..." />
          </div>
          <div style="margin-top:14px">
            <?php wpib_label('Trigger On'); ?>
            <select name="wpib_settings[webhook_events]" style="width:100%">
              <?php foreach(['new_inquiry'=>'New Inquiry','status_change'=>'Status Changed','converted'=>'Converted to Order','all'=>'All Events'] as $v=>$l): ?>
              <option value="<?php echo esc_html( $v ); ?>" <?php selected($settings['webhook_events'],$v); ?>><?php echo esc_html( $l ); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

      </div>
      </div><!-- pro wrapper -->
    </div>

    <!-- ═══ ADVANCED ══════════════════════════════════════════════ -->
    <div class="wpib-panel" data-tab="advanced">
      <div class="wpib-card" style="max-width:640px">
        <h2><?php echo wp_kses( wpib_svg('wrench'), wpib_allowed_svg_tags() ); ?> <?php esc_html_e('Advanced Options','whm-inquiry-button-for-woocommerce'); ?></h2>
        <?php wpib_toggle('delete_data_on_uninstall',$settings['delete_data_on_uninstall'],'Delete All Data on Uninstall','Remove all inquiries and settings when the plugin is deleted. Irreversible.'); ?>
        <div style="margin-top:20px;padding:16px;background:var(--s1);border-radius:var(--r4);border:1px solid var(--b1)">
          <div style="display:flex;justify-content:space-between;margin-bottom:8px">
            <span class="wpib-hint">Version</span>
            <code style="font-family:var(--font-mono);font-size:11px;background:var(--s0);padding:2px 8px;border-radius:4px;color:var(--cyan);border:1px solid var(--b1)"><?php echo esc_html( WPIB_VERSION ); ?></code>
          </div>
          <div>
            <span class="wpib-hint">Shortcodes</span>
            <div style="margin-top:6px;display:flex;flex-direction:column;gap:4px">
              <?php foreach(['[product_inquiry_button]','[product_inquiry_form]','[product_quote_cart]'] as $sc): ?>
              <code style="font-family:var(--font-mono);font-size:11px;background:var(--s0);padding:4px 10px;border-radius:4px;color:var(--indigo-d);border:1px solid var(--b1);display:block"><?php echo esc_html( $sc ); ?></code>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Sticky save bar -->
    <div class="wpib-save-bar">
      <div class="wpib-save-msg" id="wpib-save-msg" style="display:none"></div>
      <button type="button" id="wpib-save-bar" class="wpib-btn wpib-btn--primary wpib-btn--lg">
        <?php echo wp_kses( wpib_svg('check'), wpib_allowed_svg_tags() ); ?>
        <?php esc_html_e('Save Settings','whm-inquiry-button-for-woocommerce'); ?>
      </button>
    </div>

  </form>
</div>
