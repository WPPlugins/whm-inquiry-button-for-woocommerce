/**
 * WooCommerce Product Inquiry Button — Public JS v2.5
 * Full modal lifecycle, form validation, toast, quote cart bubble
 */
(function ($) {
  'use strict';

  /* ── State ──────────────────────────────────────────────────────────── */
  var _overlay   = null;
  var _modal     = null;
  var _openProdId = null;

  /* ── Util ───────────────────────────────────────────────────────────── */
  function e(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;')
      .replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
  }

  function toast(msg, type) {
    var $t = $('<div class="wpib-toast wpib-toast--' + (type||'') + '">' + e(msg) + '</div>').appendTo('body');
    setTimeout(function(){ $t.addClass('is-shown'); }, 10);
    setTimeout(function(){
      $t.removeClass('is-shown');
      setTimeout(function(){ $t.remove(); }, 300);
    }, 3200);
  }

  /* ── Build / get overlay ────────────────────────────────────────────── */
  function getOverlay() {
    if (_overlay) return _overlay;
    var html = [
      '<div class="wpib-overlay" id="wpib-overlay" role="dialog" aria-modal="true" aria-labelledby="wpib-modal-title-txt">',
        '<div class="wpib-modal" id="wpib-modal">',

          '<div class="wpib-modal-head">',
            '<span class="wpib-modal-title" id="wpib-modal-title-txt"></span>',
            '<button class="wpib-modal-close" aria-label="' + e(wpib_public.i18n.close || 'Close') + '">&#x2715;</button>',
          '</div>',

          '<div id="wpib-product-strip"></div>',

          '<div id="wpib-form-wrap" class="wpib-form-body">',
            '<div style="display:flex;justify-content:center;padding:40px 0">',
              '<div style="width:32px;height:32px;border:3px solid #e5e7eb;border-top-color:' + (window.wpib_public ? wpib_public.primary_color || '#6366f1' : '#6366f1') + ';border-radius:50%;animation:wpib-spin .7s linear infinite"></div>',
            '</div>',
          '</div>',

          '<div class="wpib-success" id="wpib-success">',
            '<div class="wpib-success__ring"><svg width="38" height="38" fill="none" viewBox="0 0 24 24" stroke="#10b981" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>',
            '<div class="wpib-success__title">' + e(wpib_public.i18n.success_title || 'Inquiry Sent!') + '</div>',
            '<p class="wpib-success__msg" id="wpib-success-msg"></p>',
            '<button class="wpib-success__close" id="wpib-success-close">' + e(wpib_public.i18n.close_btn || 'Close') + '</button>',
          '</div>',

        '</div>',
      '</div>'
    ].join('');

    _overlay = $(html).appendTo('body');
    _modal   = _overlay.find('#wpib-modal');

    // Close on backdrop click
    _overlay.on('click', function(ev) {
      if ($(ev.target).is(_overlay)) closeModal();
    });
    _overlay.on('click', '.wpib-modal-close, #wpib-success-close', closeModal);
    $(document).on('keydown.wpib', function(ev) {
      if (ev.key === 'Escape') closeModal();
    });

    return _overlay;
  }

  /* ── Open / close ───────────────────────────────────────────────────── */
  function openModal(productId) {
    _openProdId = productId;
    var $o = getOverlay();
    $('#wpib-success').removeClass('is-visible');
    $('#wpib-form-wrap').show();
    $o.addClass('is-open');
    $('body').css('overflow', 'hidden');
    _modal.find('.wpib-modal-close').first().focus();
    loadProductInfo(productId);
    loadForm(productId);
  }

  function closeModal() {
    if (_overlay) {
      _overlay.removeClass('is-open');
      $('body').css('overflow', '');
      // Return focus to trigger
      if (_openProdId) {
        $('.wpib-button[data-product-id="' + _openProdId + '"]').not('.wpib-button--whatsapp,.wpib-button--quote').first().focus();
      }
      _openProdId = null;
    }
  }

  /* ── Load product info ──────────────────────────────────────────────── */
  function loadProductInfo(productId) {
    var $strip = $('#wpib-product-strip').empty();
    $.post(wpib_public.ajax_url, {
      action: 'wpib_get_product_info',
      nonce:  wpib_public.nonce,
      product_id: productId
    }, function(res) {
      if (!res.success) return;
      var d = res.data;
      var imgHtml = d.thumbnail
        ? '<img class="wpib-product-strip__img" src="' + e(d.thumbnail) + '" alt="' + e(d.name) + '">'
        : '<div class="wpib-product-strip__img-placeholder">📦</div>';

      var html = '<div class="wpib-product-strip">' + imgHtml +
        '<div><div class="wpib-product-strip__name">' + e(d.name) + '</div>' +
        (d.sku ? '<div class="wpib-product-strip__sku">SKU: ' + e(d.sku) + '</div>' : '') +
        '</div></div>';

      $strip.html(html);
      if (d.form_title) {
        $('#wpib-modal-title-txt').text(d.form_title);
      }
      if (d.form_subtitle) {
        $strip.after('<p class="wpib-product-strip__subtitle">' + e(d.form_subtitle) + '</p>');
      }
    });
  }

  /* ── Load form ──────────────────────────────────────────────────────── */
  function loadForm(productId) {
    var $wrap = $('#wpib-form-wrap');
    $wrap.html(
      '<div style="display:flex;justify-content:center;padding:40px 0">' +
      '<div style="width:32px;height:32px;border:3px solid #e5e7eb;border-top-color:#6366f1;border-radius:50%;animation:wpib-spin .7s linear infinite"></div>' +
      '</div>'
    );

    $.post(wpib_public.ajax_url, {
      action: 'wpib_load_form',
      nonce:  wpib_public.nonce,
      product_id: productId
    }, function(res) {
      if (!res.success) { $wrap.html('<p style="padding:20px;color:#ef4444">' + e(wpib_public.i18n.error) + '</p>'); return; }
      if (res.data.title) $('#wpib-modal-title-txt').text(res.data.title);
      $wrap.html(res.data.form_html);
      initForm($wrap, productId);
    });
  }

  /* ── Init form ──────────────────────────────────────────────────────── */
  function initForm($container, productId) {
    var $form   = $container.find('.wpib-form');
    var $submit = $container.find('.wpib-submit');
    var $errBox = $container.find('.wpib-form-error');

    /* Quantity btns */
    $container.off('click.wpibqty').on('click.wpibqty', '.wpib-qty-btn', function(ev) {
      ev.preventDefault();
      var $inp = $(this).closest('.wpib-qty').find('.wpib-qty-input');
      var v    = parseInt($inp.val(), 10);
      if (isNaN(v) || v < 1) v = 1;
      v += ($(this).data('dir') === 'up') ? 1 : -1;
      $inp.val(Math.min(9999, Math.max(1, v))).trigger('change');
    });
    $container.off('blur.wpibqty').on('blur.wpibqty', '.wpib-qty-input', function() {
      var v = parseInt($(this).val(), 10);
      $(this).val(isNaN(v) || v < 1 ? 1 : Math.min(9999, v));
    });

    /* Input focus → clear error */
    $form.on('focus', '.wpib-input, .wpib-textarea', function() {
      $(this).removeClass('has-error');
      $(this).closest('.wpib-fg').find('.wpib-field-err').text('');
    });

    /* Submit */
    $submit.on('click', function(ev) {
      ev.preventDefault();
      if (!validate($form, $errBox)) return;

      $submit.addClass('loading').prop('disabled', true);
      $errBox.hide();

      var data = { action: 'wpib_submit_inquiry', nonce: wpib_public.nonce, product_id: productId };
      $form.find('[name]').each(function() {
        data[$(this).attr('name')] = $(this).val();
      });

      $.post(wpib_public.ajax_url, data, function(res) {
        if (res.success) {
          $('#wpib-form-wrap').hide();
          $('#wpib-success-msg').text((res.data && res.data.message) ? res.data.message : wpib_public.i18n.success);
          $('#wpib-success').addClass('is-visible');
        } else {
          var msg = (res.data && res.data.message) ? res.data.message : wpib_public.i18n.error;
          $errBox.text(msg).show();
          console.log('[WPIB] Submit error:', res);
        }
      }).fail(function(xhr) {
        $errBox.text(wpib_public.i18n.error).show();
        console.log('[WPIB] AJAX fail:', xhr.status, xhr.responseText);
      }).always(function() {
        $submit.removeClass('loading').prop('disabled', false);
      });
    });
  }

  /* ── Validation ─────────────────────────────────────────────────────── */
  function validate($form, $errBox) {
    var ok = true;
    $errBox.hide();

    $form.find('[required]').each(function() {
      if (!$(this).val().trim()) {
        markErr($(this), wpib_public.i18n.required_field);
        ok = false;
      }
    });

    $form.find('input[type="email"]').each(function() {
      if ($(this).val() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test($(this).val())) {
        markErr($(this), wpib_public.i18n.invalid_email);
        ok = false;
      }
    });

    if (!ok) {
      $form.find('.has-error').first().focus();
    }
    return ok;
  }

  function markErr($el, msg) {
    $el.addClass('has-error');
    $el.closest('.wpib-fg').find('.wpib-field-err').text(msg);
  }

  /* ── Quote cart ─────────────────────────────────────────────────────── */
  function addToQuote(productId) {
    $.post(wpib_public.ajax_url, {
      action: 'wpib_add_to_quote_cart',
      nonce:  wpib_public.nonce,
      product_id: productId,
      quantity: 1
    }, function(res) {
      if (res.success) {
        updateBubble(res.data.count);
        toast(wpib_public.i18n.added_to_quote, 'success');
      }
    });
  }

  function updateBubble(count) {
    var $b = $('.wpib-cart-bubble');
    if (!$b.length) return;
    $b.find('.wpib-cart-count').text(count);
    $b.toggleClass('is-visible', count > 0);
  }

  /* ── WhatsApp ────────────────────────────────────────────────────────── */
  function openWhatsApp(productId) {
    $.post(wpib_public.ajax_url, {
      action: 'wpib_prepare_whatsapp_message',
      nonce:  wpib_public.nonce,
      product_id: productId
    }, function(res) {
      if (res.success && res.data.whatsapp_url) {
        window.open(res.data.whatsapp_url, '_blank', 'noopener');
      }
    });
  }

  /* ── Event delegation ───────────────────────────────────────────────── */
  $(document).on('click', '.wpib-button[data-product-id]', function(ev) {
    ev.preventDefault();
    var pid = $(this).data('product-id');
    if (!pid) return;

    if ($(this).hasClass('wpib-button--whatsapp')) {
      openWhatsApp(pid);
    } else if ($(this).hasClass('wpib-button--quote')) {
      addToQuote(pid);
    } else {
      openModal(pid);
    }
  });

  /* ── Init quote cart bubble on load ─────────────────────────────────── */
  $(function() {
    var count = parseInt($('.wpib-cart-bubble .wpib-cart-count').text(), 10) || 0;
    if (count > 0) {
      setTimeout(function(){ updateBubble(count); }, 200);
    }
  });

})(jQuery);
