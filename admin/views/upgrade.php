<?php defined('ABSPATH') || exit; ?>
<div class="wrap wpib-wrap">

  <div class="wpib-upgrade-hero">
    <div class="wpib-upgrade-hero__eyebrow">⭐ WooCommerce Product Inquiry Button</div>
    <h1 class="wpib-upgrade-hero__title">
      Turn Every Inquiry Into<br><em>A Closed Deal</em>
    </h1>
    <p class="wpib-upgrade-hero__sub">
      The complete B2B & wholesale inquiry pipeline for WooCommerce. Quote Cart, WhatsApp, AI summaries, SLA tracking, CRM sync, PDF quotes — activate once, works forever.
    </p>
    <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;position:relative;z-index:2">
      <a href="https://wpcod.online/products/woo-product-inquiry-button-pro" target="_blank" class="wpib-btn wpib-btn--primary wpib-btn--xl">
        🛒 Get Pro Version
      </a>
      <a href="<?php echo esc_url( admin_url('admin.php?page=wpib-license') ); ?>" class="wpib-btn wpib-btn--ghost wpib-btn--lg">
        🔑 Already purchased? Activate here
      </a>
    </div>
  </div>

  <!-- Feature grid -->
  <div class="wpib-card" style="margin-bottom:24px">
    <div class="wpib-card-head">
      <h2>🚀 Everything You Get with Pro</h2>
      <span style="font-size:13px;color:var(--t2)">19 powerful features</span>
    </div>
    <div class="wpib-feat-grid">
      <?php
      $feats = [
        ['🛒','Quote Cart','Multi-product quote lists with one consolidated inquiry — perfect for B2B and wholesale.',''],
        ['📦','Convert to Order','Accept a quote and generate a real WooCommerce order in one click with pre-filled customer data.',''],
        ['💬','WhatsApp Button','Add a branded WhatsApp button with dynamic message templates per product.',''],
        ['🏷️','Price Hiding','Hide prices globally or per-product, replace with custom "price on request" text.',''],
        ['💰','Quote by Email','Reply to inquiries with your custom price. Customer receives a formatted price email.',''],
        ['📄','PDF Quote Documents','Auto-generate branded PDF quotes attached to your response emails.',''],
        ['📅','Follow-up Automation','Auto-email customers with no reply after N days. Recapture every lost lead.',''],
        ['🤖','AI Inquiry Summary','GPT-3.5 summaries of long messages so your team instantly grasps every request.','New'],
        ['⏱️','SLA Response Tracking','Set a response SLA, get alerted by email when an inquiry is about to breach it.','New'],
        ['🔄','CRM Integration','Push new inquiries to HubSpot, Salesforce, Pipedrive, Zoho, or a custom REST endpoint.','New'],
        ['👤','Team Assignment','Assign inquiries to specific team members who receive direct email notifications.','New'],
        ['📝','Internal Staff Notes','Private notes on each inquiry — visible only to your team, not the customer.','New'],
        ['💬','Slack Notifications','Post every new inquiry to a Slack channel the moment it arrives.','New'],
        ['🏢','Business Hours Mode','Auto-detect out-of-hours submissions and show a custom "we\'ll reply in X hours" notice.','New'],
        ['🔒','reCAPTCHA v3','Invisible spam protection. Zero friction for real users, zero bots.',''],
        ['📊','Advanced Analytics','Conversion rates, revenue estimates, top products, avg. response time — all in one dashboard.',''],
        ['✉️','Per-Product Email Routing','Route notifications to different team members per product, category, or tag.',''],
        ['🌍','WPML & Polylang Ready','Full multilingual support. Forms and emails auto-adapt to visitor\'s language.',''],
        ['🔗','Webhooks & Zapier','Fire webhooks on any event — new inquiry, status change, conversion, and more.',''],
      ];
      foreach ($feats as [$ico,$title,$desc,$tag]):
      ?>
      <div class="wpib-feat" <?php if($tag) echo 'style="--feat-color:rgba(251,191,36,.1)"'; ?>>
        <?php if($tag) echo '<div class="wpib-feat__tag">'.esc_html($tag).'</div>'; ?>
        <div class="wpib-feat__ico"><?php echo esc_html( $ico ); ?></div>
        <div class="wpib-feat__title"><?php echo esc_html($title); ?></div>
        <div class="wpib-feat__desc"><?php echo esc_html($desc); ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Free vs Pro comparison -->
  <div class="wpib-card" style="max-width:800px">
    <div class="wpib-card-head">
      <h2>📋 Free vs Pro — Full Comparison</h2>
    </div>
    <div class="wpib-table-wrap">
      <table class="wpib-compare-table">
        <thead>
          <tr>
            <td style="width:56%">Feature</td>
            <td>Free</td>
            <td>⭐ Pro</td>
          </tr>
        </thead>
        <tbody>
          <?php
          $compare = [
            ['Inquiry button on product pages',        true,  true ],
            ['Basic inquiry form (name/email/message)',true,  true ],
            ['Admin email notifications',              true,  true ],
            ['Customer confirmation email',            true,  true ],
            ['Inquiry management screen',              true,  true ],
            ['Mark as responded / closed',             true,  true ],
            ['Custom button text & colors',            true,  true ],
            ['Quote Cart (multi-product)',              false, true ],
            ['Convert quote to WooCommerce order',     false, true ],
            ['Send custom price by email',             false, true ],
            ['WhatsApp inquiry button',                false, true ],
            ['Price hiding per-product',               false, true ],
            ['PDF quote document generation',          false, true ],
            ['Follow-up email automation',             false, true ],
            ['AI inquiry summaries (GPT)',             false, true ],
            ['SLA response time tracking',             false, true ],
            ['CRM sync (HubSpot, Salesforce, etc.)',   false, true ],
            ['Team assignment + internal notes',       false, true ],
            ['Slack channel notifications',            false, true ],
            ['Business hours mode',                    false, true ],
            ['reCAPTCHA v3 spam protection',           false, true ],
            ['Advanced analytics dashboard',           false, true ],
            ['Per-product routing emails',             false, true ],
            ['Webhooks & Zapier integration',          false, true ],
            ['WPML / Polylang multilingual',           false, true ],
          ];
          foreach ($compare as [$f,$fr,$pr]):
          ?>
          <tr>
            <td><?php echo esc_html($f); ?></td>
            <td><?php echo $fr ? '<span style="color:var(--emerald)">✓</span>' : '<span style="color:var(--b2)">—</span>'; ?></td>
            <td><?php echo $pr ? '<span style="color:var(--emerald)">✓</span>' : '<span style="color:var(--b2)">—</span>'; ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div style="margin-top:24px;text-align:center">
      <a href="https://wpcod.online/products/woo-product-inquiry-button-pro" target="_blank" class="wpib-btn wpib-btn--primary wpib-btn--xl">
        🚀 Get the Pro License
      </a>
    </div>
  </div>

</div>
