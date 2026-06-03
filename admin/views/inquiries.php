<?php
/**
 * Template: admin/views/inquiries.php
 */
defined('ABSPATH') || exit;

// ── Single inquiry view ───────────────────────────────────────────────────────
if ( isset($action) && in_array($action, ['view','edit'], true) && isset($inquiry) && $inquiry ) :
?>
<div class="wrap wpib-wrap">
  <div class="wpib-ph">
    <div>
      <h1>
        <span class="wpib-ph-icon" style="display:flex;align-items:center;justify-content:center">
          <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
        </span>
        <?php
        // translators: %d is the inquiry ID number.
        printf( esc_html__('Inquiry #%d','whm-inquiry-button-for-woocommerce'), absint( $inquiry->id ) ); ?>
        <?php
        $bmap = ['pending'=>'pending','responded'=>'resp','converted'=>'conv','closed'=>'closed'];
        $b = $bmap[$inquiry->status] ?? 'pending';
        ?>
        <span class="wpib-badge wpib-badge-<?php echo esc_html( $b ); ?>"><?php echo esc_html(ucfirst($inquiry->status)); ?></span>
      </h1>
      <p><?php echo esc_html(date_i18n(get_option('date_format').' '.get_option('time_format'), strtotime($inquiry->created_at))); ?></p>
    </div>
    <div class="wpib-ph-actions">
      <a href="<?php echo esc_url(admin_url('admin.php?page=wpib-inquiries')); ?>" class="wpib-btn wpib-btn--ghost">
        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
        <?php esc_html_e('Back','whm-inquiry-button-for-woocommerce'); ?>
      </a>
      <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=wpib-inquiries&action=delete&inquiry_id='.$inquiry->id),'delete_inquiry_'.$inquiry->id)); ?>"
         class="wpib-btn wpib-btn--danger wpib-delete-inquiry" data-inquiry-id="<?php echo esc_attr($inquiry->id); ?>">
        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
        <?php esc_html_e('Delete','whm-inquiry-button-for-woocommerce'); ?>
      </a>
    </div>
  </div>

  <div class="g2">

    <!-- Left: Customer + Product -->
    <div style="display:flex;flex-direction:column;gap:18px">

      <div class="wpib-card">
        <h2 style="display:flex;align-items:center;gap:7px">
          <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--indigo-d)"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
          <?php esc_html_e('Customer','whm-inquiry-button-for-woocommerce'); ?>
        </h2>
        <?php foreach ([
          ['Name',     esc_html($inquiry->name)],
          ['Email',    '<a href="mailto:'.esc_attr($inquiry->email).'" style="color:var(--indigo-d)">'.esc_html($inquiry->email).'</a>'],
          ['Phone',    !empty($inquiry->phone) ? esc_html($inquiry->phone) : '<span style="color:var(--t3)">—</span>'],
          ['Quantity', !empty($inquiry->quantity) ? esc_html($inquiry->quantity) : '1'],
          ['IP',       !empty($inquiry->ip_address) ? '<span style="font-family:var(--font-mono);font-size:12px">'.esc_html($inquiry->ip_address).'</span>' : '<span style="color:var(--t3)">—</span>'],
        ] as [$lbl,$val]): ?>
        <div style="display:grid;grid-template-columns:90px 1fr;gap:10px;padding:9px 0;border-bottom:1px solid var(--b0);align-items:center">
          <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--t3)"><?php echo esc_html( $lbl ); ?></span>
          <span style="font-size:13.5px;color:var(--t1)"><?php echo wp_kses( $val, [ 'a' => [ 'href' => [], 'style' => [] ], 'span' => [ 'style' => [] ] ] ); ?></span>
        </div>
        <?php endforeach; ?>
      </div>

      <?php
      $product = wc_get_product($inquiry->product_id);
      if ($product):
        $thumb = wp_get_attachment_image_url($product->get_image_id(), 'thumbnail');
      ?>
      <div class="wpib-card">
        <h2 style="display:flex;align-items:center;gap:7px">
          <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--indigo-d)"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
          <?php esc_html_e('Product','whm-inquiry-button-for-woocommerce'); ?>
        </h2>
        <div style="display:flex;gap:12px;align-items:center">
          <?php if ($thumb): ?>
          <img src="<?php echo esc_url($thumb); ?>" style="width:56px;height:56px;border-radius:var(--r4);object-fit:cover;border:1px solid var(--b1);flex-shrink:0" />
          <?php endif; ?>
          <div>
            <div style="font-size:14px;font-weight:700;color:var(--t0);margin-bottom:5px"><?php echo esc_html($product->get_name()); ?></div>
            <?php if ($product->get_sku()): ?>
            <div style="font-size:11.5px;color:var(--t3);margin-bottom:8px">SKU: <?php echo esc_html($product->get_sku()); ?></div>
            <?php endif; ?>
            <div style="display:flex;gap:6px">
              <a href="<?php echo esc_url(get_permalink($inquiry->product_id)); ?>" target="_blank" class="wpib-btn wpib-btn--ghost wpib-btn--sm">View</a>
              <a href="<?php echo esc_url(get_edit_post_link($inquiry->product_id)); ?>" target="_blank" class="wpib-btn wpib-btn--ghost wpib-btn--sm">Edit</a>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Status -->
      <div class="wpib-card">
        <h2 style="margin-bottom:12px!important"><?php esc_html_e('Change Status','whm-inquiry-button-for-woocommerce'); ?></h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <?php foreach (['pending'=>['Pending','wpib-badge-pending'],'responded'=>['Responded','wpib-badge-resp'],'converted'=>['Converted','wpib-badge-conv'],'closed'=>['Closed','wpib-badge-closed']] as $sv=>[$sl,$sc]): ?>
          <button type="button"
            class="wpib-btn wpib-btn--ghost wpib-btn--sm wpib-status-btn <?php echo $inquiry->status===$sv?'wpib-status-btn--active':''; ?>"
            data-inquiry-id="<?php echo esc_attr($inquiry->id); ?>"
            data-status="<?php echo esc_attr($sv); ?>"
            style="<?php echo $inquiry->status===$sv?'border-color:var(--indigo-d);color:var(--indigo-d);font-weight:800':''; ?>">
            <?php echo esc_html( $sl ); ?>
          </button>
          <?php endforeach; ?>
        </div>
      </div>

    </div>

    <!-- Right: Message + Reply -->
    <div style="display:flex;flex-direction:column;gap:18px">

      <div class="wpib-card">
        <h2 style="display:flex;align-items:center;gap:7px">
          <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--indigo-d)"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
          <?php esc_html_e('Message','whm-inquiry-button-for-woocommerce'); ?>
        </h2>
        <div style="background:var(--s1);border:1px solid var(--b1);border-radius:var(--r4);padding:16px;font-size:14px;color:var(--t1);line-height:1.7;min-height:80px">
          <?php echo nl2br(esc_html($inquiry->message)); ?>
        </div>
      </div>

      <?php if (!empty($inquiry->admin_response)): ?>
      <div class="wpib-card">
        <h2 style="display:flex;align-items:center;gap:7px;color:var(--emerald)!important">
          <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          <?php esc_html_e('Previous Response','whm-inquiry-button-for-woocommerce'); ?>
        </h2>
        <div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:var(--r4);padding:16px;font-size:14px;color:#065f46;line-height:1.7">
          <?php echo nl2br(esc_html($inquiry->admin_response)); ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="wpib-card">
        <h2 style="display:flex;align-items:center;gap:7px">
          <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--indigo-d)"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
          <?php esc_html_e('Send Reply','whm-inquiry-button-for-woocommerce'); ?>
        </h2>
        <form class="wpib-inquiry-response-form" data-inquiry-id="<?php echo esc_attr($inquiry->id); ?>">
          <?php wp_nonce_field('wpib_admin_nonce','wpib_nonce'); ?>
          <textarea name="inquiry_response" rows="5" style="width:100%;margin-bottom:12px" placeholder="<?php esc_attr_e('Type your response to the customer…','whm-inquiry-button-for-woocommerce'); ?>"></textarea>
          <?php if (isset($license_manager) && $license_manager->is_premium()): ?>
          <div style="margin-bottom:14px">
            <div class="wpib-label"><?php esc_html_e('Quoted Price (optional)','whm-inquiry-button-for-woocommerce'); ?></div>
            <input type="number" name="quote_amount" step="0.01" min="0" style="max-width:180px" placeholder="0.00" value="<?php echo esc_attr($inquiry->quote_amount ?? ''); ?>" />
          </div>
          <?php endif; ?>
          <div class="wpib-response-message" style="display:none;margin-bottom:10px;font-size:13px;padding:10px 14px;border-radius:var(--r2);background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0"></div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button type="submit" class="wpib-btn wpib-btn--primary">
              <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
              <?php esc_html_e('Send Response','whm-inquiry-button-for-woocommerce'); ?>
            </button>
            <?php if (isset($license_manager) && $license_manager->is_premium()): ?>
            <button type="button" class="wpib-btn wpib-btn--success wpib-convert-to-order" data-inquiry-id="<?php echo esc_attr($inquiry->id); ?>">
              <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
              <?php esc_html_e('Convert to Order','whm-inquiry-button-for-woocommerce'); ?>
            </button>
            <?php endif; ?>
          </div>
        </form>
      </div>

    </div>
  </div>
</div>



<?php else: ?>

<!-- ── Inquiries list ─────────────────────────────────────────────────────────── -->
<div class="wrap wpib-wrap">

  <div class="wpib-ph">
    <div>
      <h1>
        <span class="wpib-ph-icon" style="display:flex;align-items:center;justify-content:center">
          <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        </span>
        <?php esc_html_e('Inquiries','whm-inquiry-button-for-woocommerce'); ?>
        <?php if (!empty($total_items)): ?>
        <span class="wpib-badge wpib-badge-resp"><?php echo esc_html(number_format($total_items)); ?> total</span>
        <?php endif; ?>
      </h1>
    </div>

    <!-- Filter bar -->
    <div class="wpib-ph-actions">
      <form method="get" style="display:flex;gap:8px;align-items:center">
        <input type="hidden" name="page" value="wpib-inquiries">
        <select name="status" onchange="this.form.submit()" style="padding:8px 12px;border-radius:var(--r2);border:1.5px solid var(--b2);background:var(--s0);font-family:var(--font-body);font-size:13px;color:var(--t0);cursor:pointer">
          <option value=""><?php esc_html_e('All Statuses','whm-inquiry-button-for-woocommerce'); ?></option>
          <?php foreach(['pending'=>'Pending','responded'=>'Responded','converted'=>'Converted','closed'=>'Closed'] as $v=>$l): ?>
          <option value="<?php echo esc_html( $v ); ?>" <?php selected($status_filter??'',$v); ?>><?php echo esc_html( $l ); ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
  </div>

  <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display
  if (isset($_GET['message'])): ?>
  <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display ?>
  <div class="wpib-notice wpib-notice--<?php echo sanitize_key( $_GET['message'] ) === 'deleted' ? 'success' : 'info'; ?>" style="margin-bottom:18px">
    <?php echo sanitize_key( $_GET['message'] ) === 'deleted' ? esc_html__('Selected inquiries deleted.','whm-inquiry-button-for-woocommerce') : esc_html__('Action completed.','whm-inquiry-button-for-woocommerce'); ?>
  </div>
  <?php endif; ?>

  <!-- Status tab pills -->
  <div style="display:flex;gap:6px;margin-bottom:18px;flex-wrap:wrap">
    <?php
    global $wpdb;
    $tbl = esc_sql( $wpdb->prefix . 'wpib_inquiries' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
    $counts = $wpdb->get_results("SELECT status, COUNT(*) as cnt FROM $tbl GROUP BY status"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
    $cnt_map = ['pending'=>0,'responded'=>0,'converted'=>0,'closed'=>0];
    foreach($counts as $c) $cnt_map[$c->status] = (int)$c->cnt;
    $total_all = array_sum($cnt_map);
    $tabs = [''  => ['All', $total_all, ''],
             'pending'   => ['Pending',   $cnt_map['pending'],   'wpib-badge-pending'],
             'responded' => ['Responded', $cnt_map['responded'], 'wpib-badge-resp'],
             'converted' => ['Converted', $cnt_map['converted'], 'wpib-badge-conv'],
             'closed'    => ['Closed',    $cnt_map['closed'],    'wpib-badge-closed']];
    foreach($tabs as $tv=>[$tl,$tc,$tbadge]):
      $active = (($status_filter??'') === $tv);
    ?>
    <a href="<?php echo esc_url(admin_url('admin.php?page=wpib-inquiries'.($tv?'&status='.$tv:''))); ?>"
       style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:999px;font-size:13px;font-weight:600;text-decoration:none;border:1.5px solid <?php echo $active?'var(--indigo-d)':'var(--b2)'; ?>;background:<?php echo $active?'var(--indigo-d)':'var(--s0)'; ?>;color:<?php echo $active?'#fff':'var(--t2)'; ?>;transition:all .15s">
      <?php echo esc_html($tl); ?>
      <span style="font-size:11px;background:<?php echo $active?'rgba(255,255,255,.25)':'var(--s2)'; ?>;padding:1px 7px;border-radius:999px;font-weight:700"><?php echo esc_html( $tc ); ?></span>
    </a>
    <?php endforeach; ?>
  </div>

  <form method="post" id="wpib-bulk-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('wpib_bulk_action','wpib_bulk_nonce'); ?>
    <input type="hidden" name="action" value="wpib_bulk_action">
    <input type="hidden" name="redirect_to" value="<?php echo esc_attr(admin_url('admin.php?page=wpib-inquiries'.($status_filter?'&status='.$status_filter:''))); ?>">

    <div class="wpib-card" style="padding:0;overflow:hidden">

      <!-- Bulk action bar -->
      <div style="display:flex;align-items:center;gap:10px;padding:12px 18px;border-bottom:1px solid var(--b1);background:var(--s1)">
        <label style="display:flex;align-items:center;gap:7px;font-size:13px;font-weight:600;color:var(--t2);cursor:pointer">
          <input type="checkbox" id="wpib-select-all" style="accent-color:var(--indigo-d);width:15px;height:15px">
          <span id="wpib-select-label">Select All</span>
        </label>
        <div style="flex:1"></div>
        <select id="wpib-bulk-action" name="bulk_action" style="padding:6px 10px;border-radius:var(--r2);border:1.5px solid var(--b2);background:var(--s0);font-family:var(--font-body);font-size:12.5px;color:var(--t0)">
          <option value="">— Bulk Action —</option>
          <option value="delete">Delete Selected</option>
          <option value="mark_responded">Mark as Responded</option>
          <option value="mark_closed">Mark as Closed</option>
        </select>
        <button type="button" id="wpib-apply-bulk" class="wpib-btn wpib-btn--ghost wpib-btn--sm">Apply</button>
        <span id="wpib-selected-count" style="font-size:12px;color:var(--t3)"></span>
      </div>

      <?php if (!empty($inquiries)): ?>
      <div class="wpib-table-wrap" style="border:none;border-radius:0">
        <table class="wpib-table">
          <thead>
            <tr>
              <th style="width:36px"></th>
              <th>#</th>
              <th><?php esc_html_e('Customer','whm-inquiry-button-for-woocommerce'); ?></th>
              <th><?php esc_html_e('Product','whm-inquiry-button-for-woocommerce'); ?></th>
              <th><?php esc_html_e('Message','whm-inquiry-button-for-woocommerce'); ?></th>
              <th><?php esc_html_e('Status','whm-inquiry-button-for-woocommerce'); ?></th>
              <th><?php esc_html_e('Received','whm-inquiry-button-for-woocommerce'); ?></th>
              <th><?php esc_html_e('Action','whm-inquiry-button-for-woocommerce'); ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($inquiries as $inq):
              $bmap2 = ['pending'=>'pending','responded'=>'resp','converted'=>'conv','closed'=>'closed'];
              $b2 = $bmap2[$inq->status]??'pending';
              $ago = human_time_diff(strtotime($inq->created_at),current_time('timestamp')).' ago';
              $prod = wc_get_product($inq->product_id);
            ?>
            <tr class="wpib-inq-row" data-id="<?php echo esc_attr($inq->id); ?>">
              <td style="text-align:center">
                <input type="checkbox" name="inquiry_ids[]" value="<?php echo esc_attr($inq->id); ?>" class="wpib-row-check" style="accent-color:var(--indigo-d);width:15px;height:15px">
              </td>
              <td><span style="font-family:var(--font-mono);font-size:11px;color:var(--t3)">#<?php echo esc_html($inq->id); ?></span></td>
              <td>
                <strong><?php echo esc_html($inq->name); ?></strong>
                <div style="font-size:11.5px;color:var(--t3);margin-top:1px"><?php echo esc_html($inq->email); ?></div>
              </td>
              <td style="font-size:12.5px;color:var(--indigo-d);font-weight:500;max-width:160px">
                <?php echo $prod ? esc_html(wp_trim_words($prod->get_name(),5)) : '<span style="color:var(--t3)">—</span>'; ?>
              </td>
              <td style="font-size:12.5px;color:var(--t2);max-width:200px">
                <?php echo esc_html(wp_trim_words($inq->message,10,'…')); ?>
              </td>
              <td><span class="wpib-badge wpib-badge-<?php echo esc_html( $b2 ); ?>"><?php echo esc_html(ucfirst($inq->status)); ?></span></td>
              <td style="font-size:11.5px;color:var(--t3);white-space:nowrap"><?php echo esc_html($ago); ?></td>
              <td>
                <a href="<?php echo esc_url(admin_url('admin.php?page=wpib-inquiries&action=view&inquiry_id='.$inq->id)); ?>"
                   class="wpib-btn wpib-btn--ghost wpib-btn--sm" style="display:inline-flex;align-items:center;gap:5px">
                  <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                  View
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if (!empty($total_pages) && $total_pages > 1): ?>
      <div style="padding:14px 20px;border-top:1px solid var(--b1);display:flex;justify-content:space-between;align-items:center">
        <span style="font-size:12.5px;color:var(--t2)">
          <?php
          // translators: %1$d is number shown, %2$d is total count.
          printf(esc_html__('Showing %1\$d of %2\$d inquiries','whm-inquiry-button-for-woocommerce'), count($inquiries), intval( $total_items ) ); ?>
        </span>
        <div style="display:flex;gap:6px;align-items:center">
          <?php
          $wpib_paginate_args = ['base'=>add_query_arg('paged','%#%'),'format'=>'','total'=>$total_pages,'current'=>$current_page??1,'prev_text'=>'&larr; Prev','next_text'=>'Next &rarr;','type'=>'array'];
          $wpib_links = paginate_links( $wpib_paginate_args );
          if ( $wpib_links ) {
              foreach ( $wpib_links as $wpib_link ) {
                  $wpib_link = str_replace( ['page-numbers','current'], ['wpib-btn wpib-btn--ghost wpib-btn--sm','wpib-btn wpib-btn--primary wpib-btn--sm'], $wpib_link );
                  echo wp_kses_post( $wpib_link );
              }
          }
          ?>
        </div>
      </div>
      <?php endif; ?>

      <?php else: ?>
      <div style="text-align:center;padding:72px 24px">
        <div style="width:60px;height:60px;background:var(--s1);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 18px;border:1.5px solid var(--b1)">
          <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" style="color:var(--t3)"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        </div>
        <div style="font-size:16px;font-weight:700;color:var(--t1);margin-bottom:6px"><?php esc_html_e('No inquiries found','whm-inquiry-button-for-woocommerce'); ?></div>
        <div style="font-size:13.5px;color:var(--t2)"><?php esc_html_e('Once customers submit inquiries they will appear here.','whm-inquiry-button-for-woocommerce'); ?></div>
      </div>
      <?php endif; ?>

    </div><!-- .wpib-card -->
  </form>

</div><!-- .wrap -->

<?php endif; ?>