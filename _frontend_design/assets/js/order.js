/* =============================================================
   Burok Translation — Order page (order.html only)
   Requires: jQuery 3.x, Bootstrap 5 bundle, main.js
   -------------------------------------------------------------
   Note for the backend: files are kept in the browser only.
   Send `state.files` and the form fields to your server in
   placeOrder() when you connect a real checkout.
============================================================= */
(function ($) {
  'use strict';

  $(function () {
    var $form = $('#orderForm');
    if (!$form.length) return;

    /* ---------- Prices (keep in sync with the home page) ---------- */
    var PRICE = {
      certifiedPage: 22,
      standardWord: 0.08,
      standardMin: 25,
      rush: 0.5,             // +50%
      promo: { WELCOME10: 0.10 }
    };
    var MAX_FILES = 10, MAX_MB = 25;
    var ALLOWED = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
    var STEP_NAMES = ['Service', 'Documents', 'Delivery', 'Details & pay'];

    var state = { step: 1, files: [], promo: null, estPages: 1 };

    /* ---------- Helpers ---------- */
    function money(n) { return '$' + n.toFixed(2); }
    function service() { return $('input[name="service"]:checked').val(); }
    function rush() { return $('input[name="speed"]:checked').val() === 'rush'; }
    function navOffset() { return ($('#mainNav').outerHeight() || 70) + 16; }
    function scrollToEl($el) {
      window.scrollTo({ top: $el.offset().top - navOffset(), behavior: 'smooth' });
    }
    function fileSize(bytes) {
      return bytes > 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }
    function fileIcon(ext) {
      if (ext === 'pdf') return 'fa-file-pdf';
      if (ext === 'doc' || ext === 'docx') return 'fa-file-word';
      return 'fa-file-image';
    }
    function escapeHtml(t) { return $('<div>').text(t).html(); }

    /* ---------- Prefill from the home page quote / links ---------- */
    var params = new URLSearchParams(window.location.search);
    if (params.get('service') === 'standard') $('#svcStandard').prop('checked', true);
    function selectIfExists($sel, val) {
      if (val && $sel.find('option').filter(function () { return $(this).text() === val; }).length) $sel.val(val);
    }
    selectIfExists($('#langFrom'), params.get('from'));
    selectIfExists($('#langTo'), params.get('to'));
    if (params.get('purpose')) $('#purpose').val(params.get('purpose'));
    if (params.get('speed') === 'rush') $('#speedRush').prop('checked', true);
    if (params.get('notary') === '1') $('#addNotary').prop('checked', true);
    var qtyParam = parseInt(params.get('qty'), 10);
    if (qtyParam > 0) {
      if (params.get('service') === 'standard') $('#wordCount').val(qtyParam);
      else state.estPages = qtyParam;
    }

    /* ---------- Quantities ---------- */
    function pageCount() {
      if (!state.files.length) return state.estPages;
      return state.files.reduce(function (sum, f) { return sum + f.pages; }, 0);
    }
    function wordCount() { return Math.max(1, parseInt($('#wordCount').val(), 10) || 1); }

    /* ---------- Delivery estimate ---------- */
    function etaDate(isRush) {
      var hours = isRush ? 12 : 24;
      var extraDays = service() === 'certified'
        ? Math.ceil(Math.max(0, pageCount() - 3) / 5)
        : Math.ceil(Math.max(0, wordCount() - 1500) / 2000);
      hours += extraDays * (isRush ? 12 : 24);
      var d = new Date(Date.now() + hours * 3600000);
      d.setMinutes(0, 0, 0);
      return d;
    }
    function formatEta(d) {
      return d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }) +
        ', ' + d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
    }

    /* ---------- Summary ---------- */
    function calc() {
      var lines = [], base, isCert = service() === 'certified';

      if (isCert) {
        var pages = pageCount();
        base = pages * PRICE.certifiedPage;
        lines.push(['Translation, ' + pages + (pages === 1 ? ' page' : ' pages') + ' × $22', base]);
      } else {
        var words = wordCount();
        base = Math.max(PRICE.standardMin, words * PRICE.standardWord);
        lines.push(['Translation, ' + words.toLocaleString() + ' words' + (words * PRICE.standardWord < PRICE.standardMin ? ' (minimum)' : ''), base]);
      }
      if (rush()) lines.push(['Rush delivery (+50%)', base * PRICE.rush]);

      if ($('#addApostille').is(':checked')) {
        lines.push(['Apostille', 89]);
        lines.push(['Notarization', 0, 'Included']);
      } else if ($('#addNotary').is(':checked')) {
        lines.push(['Notarization', 19.95]);
      }
      if ($('#addHardCopy').is(':checked')) {
        lines.push(['Printed copy and shipping', parseFloat($('#shipSpeed').val())]);
      }

      var subtotal = lines.reduce(function (s, l) { return s + l[1]; }, 0);
      var discount = state.promo ? subtotal * PRICE.promo[state.promo] : 0;
      if (discount) lines.push(['Promo ' + state.promo, -discount]);

      return { lines: lines, total: subtotal - discount, isCert: isCert };
    }

    function render() {
      var r = calc();

      $('#sumService').text(r.isCert ? 'Certified translation' : 'Standard translation');
      var from = $('#langFrom').val(), to = $('#langTo').val();
      $('#sumLang').text(from && to ? from + ' to ' + to : 'Choose languages');
      $('#sumQtyLabel').text(r.isCert ? 'Pages' : 'Words');
      $('#sumQty').text(r.isCert ? pageCount() + (state.files.length ? '' : ' (estimate)') : wordCount().toLocaleString());
      $('#sumSpeed').text(rush() ? 'Rush, about 12 hours' : 'Standard, about 24 hours');

      $('#sumLines').html(r.lines.map(function (l) {
        var val = l[2] || (l[1] < 0 ? '−' + money(-l[1]) : money(l[1]));
        return '<li' + (l[1] < 0 ? ' class="is-discount"' : '') + '><span>' + escapeHtml(l[0]) + '</span><span>' + val + '</span></li>';
      }).join(''));

      $('#sumTotal, #barTotal').text(money(r.total));
      $('#sumEta').text(formatEta(etaDate(rush())));
      $('#etaStandard').text('Ready by ' + formatEta(etaDate(false)));
      $('#etaRush').text('Ready by ' + formatEta(etaDate(true)));

      // per-service fields in step 2
      $('#wordCountBox').toggle(!r.isCert);
      $('#fileList').toggleClass('no-pages', !r.isCert);
      $('#fileListHead').css('display', state.files.length ? 'flex' : 'none').find('.pages-col').toggle(r.isCert);
    }

    /* ---------- Step 1: languages ---------- */
    $('#swapLang').on('click', function () {
      var a = $('#langFrom').val(), b = $('#langTo').val();
      $('#langFrom').val(b); $('#langTo').val(a);
      $(this).toggleClass('spun');
      render();
    });

    /* ---------- Step 2: uploads ---------- */
    var $drop = $('#dropzone'), $err = $('#uploadError');

    function addFiles(list) {
      var problems = [];
      $.each(list, function (_, file) {
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        if (ALLOWED.indexOf(ext) === -1) { problems.push(file.name + ' is not a PDF, image or Word file.'); return; }
        if (file.size > MAX_MB * 1048576) { problems.push(file.name + ' is larger than ' + MAX_MB + ' MB.'); return; }
        if (state.files.length >= MAX_FILES) { problems.push('You can add up to ' + MAX_FILES + ' files. Email us for larger orders.'); return false; }
        var dup = state.files.some(function (f) { return f.file.name === file.name && f.file.size === file.size; });
        if (!dup) state.files.push({ file: file, pages: 1, ext: ext });
      });
      $err.html(problems.map(escapeHtml).join('<br>')).toggle(problems.length > 0);
      if (state.files.length) $drop.removeClass('is-invalid');
      renderFiles();
    }

    function renderFiles() {
      $('#fileList').html(state.files.map(function (f, i) {
        return '<li class="file-item">' +
          '<span class="file-icon"><i class="fa-regular ' + fileIcon(f.ext) + '"></i></span>' +
          '<span class="file-meta"><strong>' + escapeHtml(f.file.name) + '</strong><small>' + fileSize(f.file.size) + '</small></span>' +
          '<span class="file-pages" aria-label="Pages in ' + escapeHtml(f.file.name) + '">' +
            '<button type="button" class="fp-btn" data-i="' + i + '" data-d="-1" aria-label="Fewer pages"><i class="fa-solid fa-minus"></i></button>' +
            '<span class="fp-num">' + f.pages + '</span>' +
            '<button type="button" class="fp-btn" data-i="' + i + '" data-d="1" aria-label="More pages"><i class="fa-solid fa-plus"></i></button>' +
          '</span>' +
          '<button type="button" class="file-remove" data-i="' + i + '" aria-label="Remove ' + escapeHtml(f.file.name) + '"><i class="fa-solid fa-xmark"></i></button>' +
        '</li>';
      }).join(''));
      render();
    }

    $('#fileInput').on('change', function () { addFiles(this.files); this.value = ''; });
    $drop.on('dragenter dragover', function (e) { e.preventDefault(); $drop.addClass('dragover'); })
         .on('dragleave dragend drop', function (e) { e.preventDefault(); $drop.removeClass('dragover'); })
         .on('drop', function (e) { addFiles(e.originalEvent.dataTransfer.files); });

    $('#fileList').on('click', '.fp-btn', function () {
      var f = state.files[$(this).data('i')];
      f.pages = Math.min(99, Math.max(1, f.pages + $(this).data('d')));
      renderFiles();
    }).on('click', '.file-remove', function () {
      state.files.splice($(this).data('i'), 1);
      renderFiles();
    });

    $form.on('click', '.qty-btn[data-target]', function () {
      var $in = $($(this).data('target'));
      $in.val(Math.max(1, (parseInt($in.val(), 10) || 0) + parseInt($(this).data('step'), 10)));
      render();
    });

    /* ---------- Step 3: add-ons ---------- */
    $('#addApostille').on('change', function () {
      var on = this.checked;
      $('#addNotary').prop('disabled', on).prop('checked', on || $('#addNotary').data('was') === true)
        .closest('.addon-row').toggleClass('is-included', on);
    });
    $('#addNotary').on('change', function () { $(this).data('was', this.checked); });
    $('#addNotary').data('was', $('#addNotary').is(':checked'));
    $('#addHardCopy').on('change', function () {
      $('#shippingBox').stop(true).slideToggle(220, function () { $(this).css('overflow', ''); });
    });
    if ($('#addHardCopy').is(':checked')) $('#shippingBox').show();

    /* ---------- Step 4: payment note ---------- */
    var PAY_NOTES = {
      card: "You'll enter card details on our secure payment page after you place the order.",
      paypal: "You'll finish paying in PayPal after you place the order.",
      bank: "We'll email bank details. Work starts when the transfer arrives, usually in 1 to 2 business days."
    };
    $('input[name="payment"]').on('change', function () {
      $('#payNote').html('<i class="fa-solid fa-lock"></i>' + PAY_NOTES[this.value]);
    });

    /* ---------- Promo ---------- */
    $('#promoBtn').on('click', function () {
      var code = $.trim($('#promoCode').val()).toUpperCase();
      var $msg = $('#promoMsg');
      if (PRICE.promo[code]) {
        state.promo = code;
        $msg.removeClass('err').addClass('ok').text(code + ' applied: ' + PRICE.promo[code] * 100 + '% off.');
      } else {
        state.promo = null;
        $msg.removeClass('ok').addClass('err').text(code ? 'That code isn\'t valid. Check the spelling and try again.' : 'Enter a promo code first.');
      }
      render();
    });
    $('#promoCode').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('#promoBtn').click(); } });

    /* ---------- Validation ---------- */
    function mark($el, ok) { $el.toggleClass('is-invalid', !ok); return ok; }

    function validate(step) {
      var ok = true;
      if (step === 1) {
        ok = mark($('#langFrom'), !!$('#langFrom').val()) & ok;
        var to = $('#langTo').val(), same = to && to === $('#langFrom').val() && to !== 'Other';
        $('#langToError').text(same ? 'Choose a different language from the one you translate from.' : 'Choose the language you need.');
        ok = mark($('#langTo'), !!to && !same) & ok;
      }
      if (step === 2) {
        if (!state.files.length) {
          $drop.addClass('is-invalid');
          $err.text('Add at least one file to continue.').show();
          ok = false;
        }
        if (service() === 'standard') ok = mark($('#wordCount'), wordCount() > 0) & ok;
      }
      if (step === 3 && $('#addHardCopy').is(':checked')) {
        $('[data-ship-required]').each(function () { ok = mark($(this), $.trim($(this).val()) !== '') & ok; });
      }
      if (step === 4) {
        ok = mark($('#fullName'), $.trim($('#fullName').val()).length > 1) & ok;
        ok = mark($('#email'), /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test($.trim($('#email').val()))) & ok;
        ok = mark($('#terms'), $('#terms').is(':checked')) & ok;
      }
      if (!ok) {
        var $first = $('.order-step.active').find('.is-invalid').first();
        if ($first.length) { scrollToEl($first); setTimeout(function () { $first.trigger('focus'); }, 350); }
      }
      return !!ok;
    }
    // clear an error as soon as the field is fixed
    $form.on('input change', '.is-invalid', function () {
      var v = this.type === 'checkbox' ? this.checked : $.trim($(this).val()) !== '';
      if (v) $(this).removeClass('is-invalid');
    });

    /* ---------- Wizard ---------- */
    function goTo(step, scroll) {
      state.step = step;
      $('.order-step').removeClass('active').filter('[data-step="' + step + '"]').addClass('active');
      $('.stepper-item').each(function () {
        var n = $(this).data('step');
        $(this).toggleClass('active', n === step).toggleClass('done', n < step);
      });
      $('#stepCount').text('Step ' + step + ' of 4');
      $('#stepName').text(STEP_NAMES[step - 1]);
      $('#stepBar').css('width', (step / 4 * 100) + '%');
      $('#prevBtn').toggleClass('invisible', step === 1);
      $('#nextBtn').toggle(step < 4);
      $('#submitBtn').toggle(step === 4);
      $('#barNext').html(step < 4 ? 'Continue<i class="fa-solid fa-arrow-right"></i>' : '<i class="fa-solid fa-lock"></i>Place order');
      if (scroll) scrollToEl($form);
    }

    $('#nextBtn').on('click', function () { if (validate(state.step)) goTo(state.step + 1, true); });
    $('#prevBtn').on('click', function () { goTo(Math.max(1, state.step - 1), true); });
    $('#barNext').on('click', function () {
      if (state.step < 4) $('#nextBtn').trigger('click');
      else $form.trigger('submit');
    });
    // jump back to a finished step from the stepper
    $('.stepper-item').on('click', function () {
      var n = $(this).data('step');
      if (n < state.step) goTo(n, true);
    });

    /* ---------- Place order ---------- */
    $form.on('submit', function (e) {
      e.preventDefault();
      if (state.step !== 4 || !validate(4)) return;

      var $btns = $('#submitBtn, #barNext').prop('disabled', true);
      $('#submitBtn').html('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>Placing order');

      // Replace this timeout with a request to your server / payment provider.
      setTimeout(function () {
        var orderNo = 'BT-' + Math.floor(100000 + Math.random() * 900000);
        $('#orderNumber').text(orderNo);
        $('#trackLink').attr('href', 'track.html?' + $.param({ order: orderNo, email: $.trim($('#email').val()), new: 1 }));
        $('#orderEmail').text($.trim($('#email').val()));
        $('#orderEta').text(formatEta(etaDate(rush())));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('successModal')).show();
        $btns.prop('disabled', false);
        $('#submitBtn').html('<i class="fa-solid fa-lock"></i>Place order');
      }, 1200);
    });

    /* ---------- Live updates ---------- */
    $form.on('change input', 'input[name="service"], input[name="speed"], #langFrom, #langTo, #wordCount, #addNotary, #addApostille, #addHardCopy, #shipSpeed', render);

    if (params.get('apostille') === '1') $('#addApostille').prop('checked', true).trigger('change');

    goTo(1, false);
    render();
  });

})(jQuery);
