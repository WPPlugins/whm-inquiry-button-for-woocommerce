/**
 * WooCommerce Product Inquiry Button — Admin JS v3.1
 */
(function ($) {
  'use strict';

  var nonce = (typeof wpib_admin !== 'undefined') ? wpib_admin.nonce : '';

  $(document).ready(function () {

    /* ═══ 1. TABS ═══════════════════════════════════════════════════════════ */
    var $nav = $('#wpib-nav');
    $nav.on('click', '.wpib-tab', function (e) {
      e.preventDefault();
      var tab = $(this).data('tab');
      $nav.find('.wpib-tab').removeClass('active');
      $(this).addClass('active');
      $('.wpib-panel').removeClass('active');
      $('.wpib-panel[data-tab="' + tab + '"]').addClass('active');
      try { sessionStorage.setItem('wpib_tab', tab); } catch (x) {}
    });
    try {
      var saved = sessionStorage.getItem('wpib_tab');
      if (saved && $nav.find('[data-tab="' + saved + '"]').length) {
        $nav.find('[data-tab="' + saved + '"]').trigger('click');
      } else {
        $nav.find('.wpib-tab:first').trigger('click');
      }
    } catch (x) { $nav.find('.wpib-tab:first').trigger('click'); }

    /* ═══ 2. WP COLOR PICKER ════════════════════════════════════════════════
     * Simple approach: init normally, let WP handle the swatch toggle.
     * The swatch button (.wp-color-result) already opens/closes the iris popup.
     * We only need to update the live preview on change.
     * ====================================================================== */
    /* ═══ 3. LIVE BUTTON PREVIEW ════════════════════════════════════════════ */
    // Update preview when label changes
    $('#wpib-btn-label').on('input', function () {
      var txt = $(this).val() || 'Request a Quote';
      $('#wpib-preview-btn').contents().filter(function(){ return this.nodeType === 3; }).last().replaceWith(txt);
    });

    // Helper: bind a native color input to update a preview element + sync hex field
    function bindColorPreview(inputId, previewCssProp, previewSelector) {
      var el = document.getElementById(inputId);
      if (!el) return;
      el.addEventListener('input', function () {
        var val = this.value;
        $(previewSelector).css(previewCssProp, val);
        var hexEl = document.getElementById(inputId + '_hex');
        var hidEl = document.getElementById(inputId + '_hidden');
        if (hexEl) hexEl.value = val.toUpperCase();
        if (hidEl) hidEl.value = val;
      });
    }

    // Main inquiry button
    bindColorPreview('btn-color',     'background-color', '#wpib-preview-btn');
    bindColorPreview('btn-txt-color', 'color',            '#wpib-preview-btn');

    // WhatsApp button
    bindColorPreview('wa-color',     'background-color', '#wpib-preview-wa');
    bindColorPreview('wa-txt-color', 'color',            '#wpib-preview-wa');

    // Quote Cart button
    bindColorPreview('qc-txt-color', 'color',            '#wpib-preview-qc');
    bindColorPreview('qc-color',     'background-color', '#wpib-preview-qc');

    // Label inputs → update preview text spans
    $('[name="wpib_settings[whatsapp_button_text]"]').on('input', function () {
      $('#wpib-preview-wa-txt').text($(this).val() || 'Ask on WhatsApp');
    });
    $('[name="wpib_settings[quote_cart_button_text]"]').on('input', function () {
      $('#wpib-preview-qc-txt').text($(this).val() || 'Add to Quote Cart');
    });

    /* ═══ 4. SETTINGS SAVE ══════════════════════════════════════════════════
     * Use jQuery serialize() so nested keys like wpib_settings[button_text]
     * are sent correctly as PHP-parseable arrays.
     * Append action + nonce manually (not in form to avoid double-sending).
     * ====================================================================== */
    function doSave () {
      var $btns = $('.wpib-btn--primary');
      $btns.addClass('loading').prop('disabled', true);

      var data = $('#wpib-form').serialize()
               + '&action=wpib_admin_save_settings'
               + '&nonce=' + encodeURIComponent(nonce);

      $.post(
        (typeof wpib_admin !== 'undefined' ? wpib_admin.ajax_url : ajaxurl),
        data,
        function (res) {
          var ok  = res && res.success;
          var msg = (res && res.data && res.data.message) ? res.data.message : (ok ? 'Settings saved!' : 'Error saving.');
          var cls = ok ? 'wpib-notice--success' : 'wpib-notice--error';

          $('#wpib-notice').attr('class', 'wpib-notice ' + cls)
            .html((ok ? '✓ ' : '✗ ') + msg).show();
          $('#wpib-save-msg').text(ok ? '✓ Saved' : '✗ ' + msg).show();

          setTimeout(function () { $('#wpib-notice, #wpib-save-msg').fadeOut(); }, 3000);
        }
      ).fail(function (xhr) {
        var cls = 'wpib-notice--error';
        var msg = '✗ Save failed (HTTP ' + xhr.status + '). Check your nonce / permissions.';
        $('#wpib-notice').attr('class', 'wpib-notice ' + cls).html(msg).show();
        console.warn('[WPIB] Save failed:', xhr.status, xhr.responseText);
      }).always(function () {
        $btns.removeClass('loading').prop('disabled', false);
      });
    }

    $('#wpib-save-top, #wpib-save-bar').on('click', doSave);

    /* ═══ 5. CAPTCHA TOGGLE ═════════════════════════════════════════════════ */
    $('[name="wpib_settings[enable_captcha]"]').on('change', function () {
      $('#captcha-fields').toggle(this.checked);
    });

    /* ═══ 6. CUSTOM FIELDS (Pro) ════════════════════════════════════════════ */
    var cfIndex = $('.wpib-cf-row[data-idx]').length;

    $('#wpib-add-custom-field').on('click', function () {
      $('#wpib-no-custom-fields').hide();
      var $row = $([
        '<div class="wpib-cf-row" style="display:grid;grid-template-columns:1fr 140px 80px auto;gap:10px;align-items:center;padding:11px 0;border-bottom:1px solid var(--b0)">',
          '<input type="text" name="wpib_settings[custom_fields][' + cfIndex + '][label]" placeholder="Field Label" />',
          '<select name="wpib_settings[custom_fields][' + cfIndex + '][type]" style="width:100%">',
            '<option value="text">Text</option>',
            '<option value="textarea">Textarea</option>',
            '<option value="select">Dropdown</option>',
            '<option value="checkbox">Checkbox</option>',
            '<option value="date">Date</option>',
          '</select>',
          '<label class="wpib-sw" title="Required">',
            '<input type="checkbox" name="wpib_settings[custom_fields][' + cfIndex + '][required]" value="1">',
            '<span class="wpib-sw-track"></span>',
          '</label>',
          '<button type="button" class="wpib-btn wpib-btn--danger wpib-btn--sm wpib-remove-cf" title="Remove">',
            '<svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>',
          '</button>',
        '</div>'
      ].join(''));
      $('#wpib-custom-fields-list').append($row);
      cfIndex++;
    });

    $(document).on('click', '.wpib-remove-cf', function () {
      $(this).closest('.wpib-cf-row').fadeOut(200, function () {
        $(this).remove();
        if (!$('.wpib-cf-row').length) {
          $('#wpib-no-custom-fields').show();
        }
      });
    });

    /* ═══ 7. LICENSE ACTIONS ════════════════════════════════════════════════ */
    function showLfNotice (msg, type) {
      $('#wpib-lf-notice').attr('class', 'wpib-notice wpib-notice--' + type).text(msg).show();
    }

    $('#wpib-activate').on('click', function () {
      var code  = $('#wpib-code').val().trim();
      var email = $('#wpib-email').val().trim();
      if (!code || !email) { showLfNotice('License key and email are required.', 'error'); return; }
      $(this).addClass('loading').prop('disabled', true);
      $.post(ajaxurl, { action: 'wpib_activate_license', nonce: nonce, purchase_code: code, email: email }, function (res) {
        showLfNotice(res.data.message, res.success ? 'success' : 'error');
        if (res.success) setTimeout(function () { location.reload(); }, 1500);
        else $('#wpib-trouble').slideDown(260);
      }).fail(function () { showLfNotice('Network error.', 'error'); })
      .always(function () { $('#wpib-activate').removeClass('loading').prop('disabled', false); });
    });

    $('#wpib-deactivate').on('click', function () {
      if (!confirm('Deactivate this license? Pro features will be disabled.')) return;
      $(this).addClass('loading').prop('disabled', true);
      $.post(ajaxurl, { action: 'wpib_deactivate_license', nonce: nonce }, function (res) {
        if (res.success) location.reload();
      }).always(function () { $('#wpib-deactivate').removeClass('loading').prop('disabled', false); });
    });

    $('#wpib-recheck').on('click', function () {
      $(this).addClass('loading').prop('disabled', true);
      $.post(ajaxurl, { action: 'wpib_recheck_license', nonce: nonce }, function () { location.reload(); });
    });

    /* ═══ 8. INQUIRY RESPONSE FORM ══════════════════════════════════════════ */
    $('.wpib-inquiry-response-form').on('submit', function (e) {
      e.preventDefault();
      var $form = $(this), $btn = $form.find('[type=submit]');
      var $msg  = $form.find('.wpib-response-message');
      var resp  = $form.find('[name=inquiry_response]').val();
      if (!resp) { $msg.text('Please enter a response.').show(); return; }
      $btn.prop('disabled', true); $msg.text('Sending…').show();
      $.post(ajaxurl, {
        action: 'wpib_admin_inquiry_action', nonce: nonce,
        inquiry_action: 'send_response', inquiry_id: $form.data('inquiry-id'),
        response_text: resp, quote_amount: $form.find('[name=quote_amount]').val()
      }, function (res) {
        $msg.text(res.success ? res.data.message : (res.data.message || 'Error.'));
        if (res.success) { $form.slideUp(); $('.wpib-inquiry-admin-response').slideDown(); }
      }).always(function () { $btn.prop('disabled', false); });
    });

    /* ═══ 9. STATUS CHANGE ══════════════════════════════════════════════════ */
    $('.wpib-update-status').on('change', function () {
      var $sel = $(this), id = $sel.data('inquiry-id'), st = $sel.val();
      if (!confirm('Change status to "' + st + '"?')) { $sel.val($sel.data('current-status')); return; }
      $.post(ajaxurl, { action: 'wpib_admin_inquiry_action', nonce: nonce, inquiry_action: 'update_status', inquiry_id: id, status: st }, function (res) {
        if (!res.success) { alert(res.data.message || 'Error.'); $sel.val($sel.data('current-status')); }
      });
    });

    /* ═══ 10. DELETE / CONVERT ══════════════════════════════════════════════ */
    $(document).on('click', '.wpib-delete-inquiry', function (e) {
      e.preventDefault();
      if (!confirm((typeof wpib_admin !== 'undefined') ? wpib_admin.i18n.confirm_delete : 'Delete?')) return;
      $.post(ajaxurl, { action: 'wpib_admin_inquiry_action', nonce: nonce, inquiry_action: 'delete', inquiry_id: $(this).data('inquiry-id') }, function (res) {
        if (res.success) window.location.href = 'admin.php?page=wpib-inquiries&message=deleted';
        else alert(res.data.message || 'Error.');
      });
    });

    $(document).on('click', '.wpib-convert-to-order', function (e) {
      e.preventDefault();
      if (!confirm('Convert this inquiry to a WooCommerce order?')) return;
      var $btn = $(this).prop('disabled', true).text('Converting…');
      $.post(ajaxurl, { action: 'wpib_admin_inquiry_action', nonce: nonce, inquiry_action: 'convert_to_order', inquiry_id: $btn.data('inquiry-id') }, function (res) {
        if (res.success) {
          alert(res.data.message);
          $btn.text('View Order').off('click').on('click', function () { window.location.href = res.data.order_url; });
        } else {
          alert(res.data.message || 'Error.');
          $btn.prop('disabled', false).text('Convert to Order');
        }
      });
    });

  }); // ready

  /* ═══ CUSTOM FIELDS outside ready (also need for inline JS on inquiries) ═ */

})(jQuery);

/* ═══ INQUIRIES LIST — select all, bulk actions ══════════════════════════════ */
jQuery(function ($) {
    var nonce = (typeof wpib_admin !== 'undefined') ? wpib_admin.nonce : '';

    // Select all checkbox
    $('#wpib-select-all').on('change', function () {
        $('.wpib-row-check').prop('checked', this.checked);
        updateBulkCount();
    });
    $(document).on('change', '.wpib-row-check', function () {
        var all     = $('.wpib-row-check').length;
        var checked = $('.wpib-row-check:checked').length;
        $('#wpib-select-all')
            .prop('indeterminate', checked > 0 && checked < all)
            .prop('checked', checked === all);
        updateBulkCount();
    });
    function updateBulkCount() {
        var n = $('.wpib-row-check:checked').length;
        $('#wpib-selected-count').text(n > 0 ? n + ' selected' : '');
        $('#wpib-select-label').text(n > 0 ? n + ' selected' : 'Select All');
    }

    // Apply bulk action
    $('#wpib-apply-bulk').on('click', function () {
        var action = $('#wpib-bulk-action').val();
        var ids    = $('.wpib-row-check:checked').map(function () { return $(this).val(); }).get();
        if (!action)    { alert('Please select a bulk action.'); return; }
        if (!ids.length){ alert('Please select at least one inquiry.'); return; }
        if (action === 'delete' && !confirm('Delete ' + ids.length + ' inquiry/inquiries? This cannot be undone.')) return;

        if (action === 'delete') {
            var done = 0;
            ids.forEach(function (id) {
                $.post(ajaxurl, { action: 'wpib_admin_inquiry_action', nonce: nonce, inquiry_action: 'delete', inquiry_id: id }, function (r) {
                    if (r.success) { $('.wpib-inq-row[data-id="' + id + '"]').fadeOut(200, function () { $(this).remove(); }); }
                    if (++done === ids.length) { setTimeout(function () { location.reload(); }, 300); }
                });
            });
        } else {
            var status = action === 'mark_responded' ? 'responded' : 'closed';
            var done2  = 0;
            ids.forEach(function (id) {
                $.post(ajaxurl, { action: 'wpib_admin_inquiry_action', nonce: nonce, inquiry_action: 'update_status', inquiry_id: id, status: status }, function () {
                    if (++done2 === ids.length) { location.reload(); }
                });
            });
        }
    });
});

/* ═══ INQUIRY DETAIL — status change buttons ════════════════════════════════ */
jQuery(function ($) {
    var nonce = (typeof wpib_admin !== 'undefined') ? wpib_admin.nonce : '';
    $('.wpib-status-btn').on('click', function () {
        var $btn = $(this);
        $.post(ajaxurl, {
            action:         'wpib_admin_inquiry_action',
            nonce:          nonce,
            inquiry_action: 'update_status',
            inquiry_id:     $btn.data('inquiry-id'),
            status:         $btn.data('status')
        }, function (r) {
            if (r.success) {
                $('.wpib-status-btn').css({ 'border-color': '', 'color': '', 'font-weight': '' });
                $btn.css({ 'border-color': 'var(--indigo-d)', 'color': 'var(--indigo-d)', 'font-weight': '800' });
            }
        });
    });
});
