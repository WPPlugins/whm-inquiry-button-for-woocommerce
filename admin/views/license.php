<?php
/**
 * Template: admin/views/license.php
 * All icons are inline SVG — zero emoji.
 */
defined('ABSPATH') || exit;
$is_active = ('active' === $status);

// ── SVG helpers ───────────────────────────────────────────────────────────────
$svg = [
  'shield_check' => '<svg width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>',
  'shield_off'   => '<svg width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.75c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.248-8.25-3.286zm0 13.036h.008v.008H12v-.008z"/></svg>',
  'clock'        => '<svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/></svg>',
  'globe'        => '<svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418"/></svg>',
  'support'      => '<svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>',
  'refresh'      => '<svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>',
  'x_circle'     => '<svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
  'key'          => '<svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/></svg>',
  'check_circle' => '<svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
  'plug'         => '<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>',
  'trash'        => '<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>',
  'lock'         => '<svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>',
  'check'        => '<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>',
  'warning'      => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>',
];
?>
<div class="wrap wpib-wrap">

  <div class="wpib-ph">
    <div>
      <h1>
        <span class="wpib-ph-icon" style="display:flex;align-items:center;justify-content:center">
          <?php echo wp_kses( $svg['key'], wpib_allowed_svg_tags() ); ?>
        </span>
        <?php esc_html_e('License','whm-inquiry-button-for-woocommerce'); ?>
        <span class="wpib-badge <?php echo $is_active ? 'wpib-badge-active' : 'wpib-badge-inactive'; ?>" style="display:inline-flex;align-items:center;gap:4px">
          <?php echo wp_kses( $is_active ? $svg['check'] : $svg['x_circle'], wpib_allowed_svg_tags() ); ?>
          <?php echo $is_active ? 'Active' : 'Inactive'; ?>
        </span>
      </h1>
      <p><?php esc_html_e('Manage your Pro license to unlock all advanced features.','whm-inquiry-button-for-woocommerce'); ?></p>
    </div>
  </div>

  <!-- Status hero -->
  <div class="wpib-license-hero <?php echo $is_active ? 'wpib-license-hero--active' : ''; ?>">
    <div class="wpib-lh-inner">

      <!-- Icon -->
      <div class="wpib-lh-icon" style="color:<?php echo $is_active ? '#059669' : '#94a3b8'; ?>">
        <?php echo wp_kses( $is_active ? $svg['shield_check'] : $svg['shield_off'], wpib_allowed_svg_tags() ); ?>
      </div>

      <div class="wpib-lh-body">
        <div class="wpib-lh-status">
          <?php echo esc_html( match($status) {
            'active'     => 'Pro License Active',
            'expired'    => 'License Expired',
            'error'      => 'Verification Error',
            'unlicensed' => 'No License Activated',
            default      => ucfirst($status)
          } ); ?>
        </div>
        <div class="wpib-lh-desc">
          <?php if ($is_active):
            echo 'Your Pro license is active on this domain. All features are enabled.';
          else:
            echo 'Enter your license key below to unlock Pro features on this site.';
          endif; ?>
        </div>

        <div class="wpib-lh-pills">
          <?php if (!empty($license_data['last_checked'])): ?>
          <span class="wpib-lh-pill">
            <?php echo wp_kses( $svg['clock'], wpib_allowed_svg_tags() ); ?>
            Verified: <?php echo esc_html($license_data['last_checked']); ?>
            <button id="wpib-recheck" class="wpib-btn wpib-btn--ghost wpib-btn--sm" style="padding:3px 9px;font-size:10.5px;margin-left:2px;display:inline-flex;align-items:center;gap:4px">
              <?php echo wp_kses( $svg['refresh'], wpib_allowed_svg_tags() ); ?> Re-check
            </button>
          </span>
          <?php endif; ?>
          <?php if ($is_active && !empty($license_data['domain'])): ?>
          <span class="wpib-lh-pill">
            <?php echo wp_kses( $svg['globe'], wpib_allowed_svg_tags() ); ?>
            <?php echo esc_html($license_data['domain']); ?>
          </span>
          <?php endif; ?>
          <?php if ($is_active && !empty($license_data['support_expires'])): ?>
          <span class="wpib-lh-pill">
            <?php echo wp_kses( $svg['support'], wpib_allowed_svg_tags() ); ?>
            Support until <?php echo esc_html($license_data['support_expires']); ?>
          </span>
          <?php endif; ?>
          <?php if ($is_active && !empty($license_data['product'])): ?>
          <span class="wpib-lh-pill">
            <?php echo wp_kses( $svg['check_circle'], wpib_allowed_svg_tags() ); ?>
            <?php echo esc_html($license_data['product']); ?>
          </span>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($is_active): ?>
      <div class="wpib-lh-actions">
        <button id="wpib-deactivate" class="wpib-btn wpib-btn--danger" style="display:inline-flex;align-items:center;gap:6px">
          <?php echo wp_kses( $svg['trash'], wpib_allowed_svg_tags() ); ?> Deactivate
        </button>
      </div>
      <?php endif; ?>

    </div>
  </div>

  <?php if (defined('WPIB_LICENSE_BYPASS') && WPIB_LICENSE_BYPASS): ?>
  <div class="wpib-notice wpib-notice--warning" style="display:flex;align-items:center;gap:8px;margin-bottom:18px">
    <?php echo wp_kses( $svg['warning'], wpib_allowed_svg_tags() ); ?>
    Dev bypass is active <code style="font-family:monospace;background:rgba(0,0,0,.06);padding:1px 6px;border-radius:3px">WPIB_LICENSE_BYPASS = true</code> — remove before going live.
  </div>
  <?php endif; ?>

  <?php if (!$is_active): ?>
  <!-- Activation form -->
  <div class="wpib-lf-card">
    <div class="wpib-lf-card-head">
      <h2 style="display:flex;align-items:center;gap:8px">
        <span style="color:var(--indigo-d)"><?php echo wp_kses( $svg['key'], wpib_allowed_svg_tags() ); ?></span>
        Activate Your Pro License
      </h2>
      <p>Enter the license key from your purchase at <a href="https://wpcod.online/products/woo-product-inquiry-button-pro" target="_blank">wpcod.online</a>.</p>
    </div>
    <div class="wpib-lf-card-body">

      <div id="wpib-lf-notice" style="display:none"></div>

      <div class="g2" style="margin-bottom:20px">
        <div>
          <div class="wpib-label">License Key <span style="color:var(--rose)">*</span></div>
          <input type="text" id="wpib-code" class="large-text wpib-mono"
            placeholder="WPIB-XXXX-XXXX-XXXX-XXXX"
            value="<?php echo esc_attr($license_data['code'] ?? ''); ?>"
            autocomplete="off" />
          <p class="wpib-hint">The key from your purchase confirmation email.</p>
        </div>
        <div>
          <div class="wpib-label">Email Address <span style="color:var(--rose)">*</span></div>
          <input type="email" id="wpib-email" class="large-text"
            value="<?php echo esc_attr($license_data['email'] ?? get_option('admin_email')); ?>" />
          <p class="wpib-hint">Email used when you purchased.</p>
        </div>
      </div>

      <div style="margin-bottom:22px;max-width:380px">
        <div class="wpib-label">Domain Being Registered</div>
        <input type="text" class="wpib-mono" value="<?php echo esc_attr(wp_parse_url(home_url(), PHP_URL_HOST)); ?>" readonly style="max-width:340px;opacity:.6" />
      </div>

      <button id="wpib-activate" class="wpib-btn wpib-btn--primary wpib-btn--lg" style="display:inline-flex;align-items:center;gap:8px">
        <?php echo wp_kses( $svg['check_circle'], wpib_allowed_svg_tags() ); ?>
        Activate License
      </button>

    </div>
  </div>

  <!-- Troubleshoot — hidden until activation fails -->
  <div class="wpib-card" id="wpib-trouble" style="display:none;max-width:640px">
    <h3 style="display:flex;align-items:center;gap:7px;color:var(--amber)!important">
      <?php echo wp_kses( $svg['warning'], wpib_allowed_svg_tags() ); ?> Activation Troubleshooting
    </h3>
    <ul style="color:var(--t2);font-size:13px;line-height:2.2;margin:0;padding-left:18px">
      <li>Make sure you copy the full license key exactly as received.</li>
      <li>Each license activates on one domain. Deactivate first if moving domains.</li>
      <li>Wait a few minutes after purchasing before activating.</li>
      <li>Still stuck? <a href="mailto:support@wpcod.online" target="_blank" style="color:var(--indigo-d)">Contact support at support@wpcod.online</a>.</li>
    </ul>
  </div>
  <?php endif; ?>

  <!-- What's included -->
  <div class="wpib-card">
    <div class="wpib-card-head">
      <h2 style="margin-bottom:0!important;display:flex;align-items:center;gap:8px">
        <span style="color:var(--indigo-d)"><?php echo wp_kses( $svg['check_circle'], wpib_allowed_svg_tags() ); ?></span>
        Pro Features Included
      </h2>
    </div>
    <div class="wpib-feat-grid">
      <?php
      $feats = [
        ['cart',     'Quote Cart',           'Multi-product quote lists with one consolidated submission.'],
        ['convert',  'Convert to Order',      'Turn accepted quotes into live WooCommerce orders instantly.'],
        ['whatsapp', 'WhatsApp Button',       'Branded WhatsApp inquiry button with dynamic message templates.'],
        ['price',    'Price Hiding',          'Hide prices per-product or globally, show custom text instead.'],
        ['pdf',      'PDF Quotes',            'Generate branded PDF quote documents attached to response emails.'],
        ['followup', 'Follow-up Automation',  'Auto-email customers who haven\'t been responded to after N days.'],
        ['captcha',  'reCAPTCHA v3',          'Invisible spam protection, zero friction for real users.'],
        ['analytics','Advanced Analytics',    'Conversion rates, revenue estimates, response time KPIs.'],
        ['routing',  'Per-Product Routing',   'Route notifications to different emails per product or category.'],
        ['webhook',  'Webhooks & Zapier',     'Fire webhooks on any event, connect to any automation platform.'],
        ['sla',      'SLA Tracking',          'Get alerted when an inquiry hasn\'t been answered within your SLA.'],
        ['multilang','Multilingual',          'Full WPML & Polylang support — forms adapt to visitor language.'],
      ];
      $feat_icons = [
        'cart'      => '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>',
        'convert'   => '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>',
        'whatsapp'  => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" style="color:#25d366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>',
        'price'     => '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z"/></svg>',
        'pdf'       => '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>',
        'followup'  => '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>',
        'captcha'   => '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>',
        'analytics' => '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>',
        'routing'   => '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 7.5h-.75A2.25 2.25 0 004.5 9.75v7.5a2.25 2.25 0 002.25 2.25h7.5a2.25 2.25 0 002.25-2.25v-7.5a2.25 2.25 0 00-2.25-2.25h-.75m-6 3.75l3 3m0 0l3-3m-3 3V1.5m6 9h.75a2.25 2.25 0 012.25 2.25v7.5a2.25 2.25 0 01-2.25 2.25h-7.5a2.25 2.25 0 01-2.25-2.25v-.75"/></svg>',
        'webhook'   => '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/></svg>',
        'sla'       => '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        'multilang' => '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 21l5.25-11.25L21 21m-9-3h7.5M3 5.621a48.474 48.474 0 016-.371m0 0c1.12 0 2.233.038 3.334.114M9 5.25V3m3.334 2.364C11.176 10.658 7.69 15.08 3 17.502m9.334-12.138c.896.061 1.785.147 2.666.257m-4.589 8.495a18.023 18.023 0 01-3.827-5.802"/></svg>',
      ];
      foreach ($feats as [$key, $title, $desc]): ?>
      <div class="wpib-feat">
        <div class="wpib-feat__ico" style="color:var(--indigo-d)"><?php echo wp_kses( $feat_icons[$key] ?? '', wpib_allowed_svg_tags() ); ?></div>
        <div class="wpib-feat__title"><?php echo esc_html($title); ?></div>
        <div class="wpib-feat__desc"><?php echo esc_html($desc); ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

</div><!-- .wrap -->

