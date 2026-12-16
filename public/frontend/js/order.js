/* =============================================================
   Burok Translation — Order page
   Requires: jQuery 3.x, Bootstrap 5 bundle, main.js
   -------------------------------------------------------------
   Prices, promo codes and page estimates come from the server
   (POST /quote and POST /documents/analyze). The order is priced
   again on the server when it is placed; nothing here is trusted.
============================================================= */
(function ($) {
  'use strict';

  $(function () {
    var $form = $('#orderForm');
    if (!$form.length) return;

    var CFG = $.extend({ rushPercent: 50, maxFiles: 10, maxBytes: 25 * 1048576 }, window.BUROK_ORDER || {});
    var MAX_MB = Math.round(CFG.maxBytes / 1048576);
    var ALLOWED = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
    var STEP_NAMES = ['Service', 'Documents', 'Delivery', 'Details & pay'];
    var CSRF = $('meta[name="csrf-token"]').attr('content') || $form.find('input[name="_token"]').val();

    var state = { step: 1, files: [], promo: null, estPages: 1, quote: null, wordsTouched: false };

    /* ---------- Helpers ---------- */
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
    function langName($sel) { var v = $sel.val(); return v ? $sel.find('option:selected').text() : ''; }

    /* ---------- Prefill from the home page quote / links ---------- */
    var params = new URLSearchParams(window.location.search);
    if (params.get('service') === 'standard') $('#svcStandard').prop('checked', true);
    function selectIfExists($sel, val) {
      var $opt = val ? $sel.find('option').filter(function () { return $(this).text() === val; }) : $();
      if ($opt.length) $sel.val($opt.first().val());
    }
    selectIfExists($('#langFrom'), params.get('from'));
    selectIfExists($('#langTo'), params.get('to'));
    if (params.get('purpose') && $('#purpose option[value="' + params.get('purpose') + '"]').length) $('#purpose').val(params.get('purpose'));
    if (params.get('speed') === 'rush') $('#speedRush').prop('checked', true);
    if (params.get('notary') === '1') $('#addNotary').prop('checked', true);
    var qtyParam = parseInt(params.get('qty'), 10);
    if (qtyParam > 0) {
      if (params.get('service') === 'standard') { $('#wordCount').val(qtyParam); state.wordsTouched = true; }
      else state.estPages = qtyParam;
    }

    /* ---------- Quantities ---------- */
    function pageCount() {
      if (!state.files.length) return state.estPages;
      return state.files.reduce(function (sum, f) { return sum + f.pages; }, 0);
    }
    function wordCount() { return Math.max(1, parseInt($('#wordCount').val(), 10) || 1); }

    /* ---------- Delivery estimate (same rule as the server) ---------- */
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

    /* ---------- Price from the server ---------- */
    function quotePayload() {
      var isCert = service() === 'certified';
      return {
        service: service(),
        pages: isCert ? pageCount() : null,
        words: isCert ? null : wordCount(),
        rush: rush() ? 1 : 0,
        notarization: $('#addNotary').is(':checked') ? 1 : 0,
        apostille: $('#addApostille').is(':checked') ? 1 : 0,
        printed_copy: $('#addHardCopy').is(':checked') ? 1 : 0,
        shipping_method: $('#shipSpeed').val(),
        promo_code: state.promo || null
      };
    }

    var quoteTimer = null, quoteXhr = null;
    function refreshQuote(promoCheck) {
      clearTimeout(quoteTimer);
      quoteTimer = setTimeout(function () {
        if (quoteXhr) quoteXhr.abort();
        quoteXhr = $.ajax({
          url: $form.data('quote-url'),
          method: 'POST',
          data: quotePayload(),
          dataType: 'json',
          headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' }
        }).done(function (res) {
          var q = res.data || res;
          state.quote = q;
          if (q.promo) {
            var $msg = $('#promoMsg');
            if (q.promo.applied) {
              $msg.removeClass('err').addClass('ok').text(q.promo.message);
            } else {
              state.promo = null;
              $msg.removeClass('ok').addClass('err').text(q.promo.message);
            }
          } else if (promoCheck) {
            $('#promoMsg').removeClass('ok err').text('');
          }
          render();
        }).fail(function (xhr) {
          if (xhr.statusText === 'abort') return;
          var errors = (xhr.responseJSON && xhr.responseJSON.errors) || {};
          if (errors.promo_code) {
            state.promo = null;
            $('#promoMsg').removeClass('ok').addClass('err').text(errors.promo_code[0]);
            refreshQuote();
          } else if (xhr.status === 429) {
            $('#promoMsg').removeClass('ok').addClass('err').text('Too many tries. Please wait a minute and try again.');
          }
        });
      }, promoCheck ? 0 : 250);
    }

    /* ---------- Summary ---------- */
    function render() {
      var isCert = service() === 'certified', q = state.quote;

      $('#sumService').text(isCert ? 'Certified translation' : 'Standard translation');
      var from = langName($('#langFrom')), to = langName($('#langTo'));
      $('#sumLang').text(from && to ? from + ' to ' + to : 'Choose languages');
      $('#sumQtyLabel').text(isCert ? 'Pages' : 'Words');
      $('#sumQty').text(isCert ? pageCount() + (state.files.length ? '' : ' (estimate)') : wordCount().toLocaleString());
      $('#sumSpeed').text(rush() ? 'Rush, about 12 hours' : 'Standard, about 24 hours');

      if (q && q.service === service()) {
        var lines = q.lines.map(function (l) {
          var val = l.note && l.amount_cents === 0 ? l.note : '$' + l.amount;
          var label = l.label + (l.note && l.amount_cents !== 0 ? ' (' + l.note.toLowerCase() + ')' : '');
          return '<li><span>' + escapeHtml(label) + '</span><span>' + escapeHtml(val) + '</span></li>';
        });
        if (q.discount_cents > 0 && q.promo) {
          lines.push('<li class="is-discount"><span>Promo ' + escapeHtml(q.promo.code) + '</span><span>−$' + escapeHtml(q.discount) + '</span></li>');
        }
        $('#sumLines').html(lines.join(''));
        $('#sumTotal, #barTotal').text('$' + q.total);
      }

      $('#sumEta').text(formatEta(etaDate(rush())));
      $('#etaStandard').text('Ready by ' + formatEta(etaDate(false)));
      $('#etaRush').text('Ready by ' + formatEta(etaDate(true)));

      // per-service fields in step 2
      $('#wordCountBox').toggle(!isCert);
      $('#fileList').toggleClass('no-pages', !isCert);
      $('#fileListHead').css('display', state.files.length ? 'flex' : 'none').find('.pages-col').toggle(isCert);
    }

    function update() { render(); refreshQuote(); }

    /* ---------- Step 1: languages ---------- */
    $('#swapLang').on('click', function () {
      var a = $('#langFrom').val(), b = $('#langTo').val();
      $('#langFrom').val(b); $('#langTo').val(a);
      $(this).toggleClass('spun');
      render();
    });

    /* ---------- Step 2: uploads (each file is read on the server for a page estimate) ---------- */
    var $drop = $('#dropzone'), $err = $('#uploadError');

    function analyze(f) {
      var data = new FormData();
      data.append('file', f.file);
      f.reading = true;
      $.ajax({
        url: $form.data('analyze-url'),
        method: 'POST',
        data: data,
        processData: false,
        contentType: false,
        dataType: 'json',
        headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' }
      }).done(function (res) {
        var a = res.data || res;
        if (!f.touched && a.estimated_pages) f.pages = Math.min(99, Math.max(1, a.estimated_pages));
        f.words = a.estimated_words || 0;
        f.note = a.note || '';
      }).fail(function (xhr) {
        var errors = (xhr.responseJSON && xhr.responseJSON.errors) || {};
        f.note = errors.file ? errors.file[0] : 'We couldn\'t read this file. Set the page count yourself.';
      }).always(function () {
        f.reading = false;
        syncWords();
        renderFiles();
        refreshQuote();
      });
    }

    // Standard translation: fill the word count from our estimate until the customer changes it.
    function syncWords() {
      if (state.wordsTouched || service() !== 'standard') return;
      var words = state.files.reduce(function (s, f) { return s + (f.words || 0); }, 0);
      if (words > 0) $('#wordCount').val(words);
    }

    function addFiles(list) {
      var problems = [];
      $.each(list, function (_, file) {
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        if (ALLOWED.indexOf(ext) === -1) { problems.push(file.name + ' is not a PDF, image or Word file.'); return; }
        if (file.size > CFG.maxBytes) { problems.push(file.name + ' is larger than ' + MAX_MB + ' MB.'); return; }
        if (state.files.length >= CFG.maxFiles) { problems.push('You can add up to ' + CFG.maxFiles + ' files. Email us for larger orders.'); return false; }
        var dup = state.files.some(function (f) { return f.file.name === file.name && f.file.size === file.size; });
        if (!dup) {
          var f = { file: file, pages: 1, ext: ext, words: 0, touched: false, reading: false, note: '' };
          state.files.push(f);
          analyze(f);
        }
      });
      $err.html(problems.map(escapeHtml).join('<br>')).toggle(problems.length > 0);
      if (state.files.length) $drop.removeClass('is-invalid');
      renderFiles();
      refreshQuote();
    }

    function renderFiles() {
      $('#fileList').html(state.files.map(function (f, i) {
        var meta = fileSize(f.file.size) + (f.reading ? ' · counting pages…' : (f.note ? ' · ' + f.note : ''));
        return '<li class="file-item">' +
          '<span class="file-icon"><i class="fa-regular ' + fileIcon(f.ext) + '"></i></span>' +
          '<span class="file-meta"><strong>' + escapeHtml(f.file.name) + '</strong><small>' + escapeHtml(meta) + '</small></span>' +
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
      f.touched = true;
      renderFiles();
      refreshQuote();
    }).on('click', '.file-remove', function () {
      state.files.splice($(this).data('i'), 1);
      syncWords();
      renderFiles();
      refreshQuote();
    });

    $form.on('click', '.qty-btn[data-target]', function () {
      var $in = $($(this).data('target'));
      $in.val(Math.max(1, (parseInt($in.val(), 10) || 0) + parseInt($(this).data('step'), 10)));
      state.wordsTouched = true;
      update();
    });
    $('#wordCount').on('input', function () { state.wordsTouched = true; });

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
      bank: "We'll show the bank details after you place the order. Work starts when the transfer arrives, usually in 1 to 2 business days.",
      invoice: 'Work starts right away. This order goes on your company\'s monthly invoice, due ' + ((window.BUROK_ORDER || {}).netDays || 30) + ' days after it is issued.'
    };
    function payNote() {
      var kind = $('input[name="payment"]:checked').data('kind');
      if (kind && PAY_NOTES[kind]) $('#payNote').html('<i class="fa-solid fa-lock"></i>' + PAY_NOTES[kind]);
    }
    $('input[name="payment"]').on('change', payNote);
    payNote();

    /* ---------- Promo (checked by the server) ---------- */
    $('#promoBtn').on('click', function () {
      var code = $.trim($('#promoCode').val()).toUpperCase();
      if (!code) {
        state.promo = null;
        $('#promoMsg').removeClass('ok').addClass('err').text('Enter a promo code first.');
        refreshQuote();
        return;
      }
      state.promo = code;
      refreshQuote(true);
    });
    $('#promoCode').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('#promoBtn').click(); } });

    /* ---------- Validation ---------- */
    function mark($el, ok) { $el.toggleClass('is-invalid', !ok); return ok; }

    function validate(step) {
      var ok = true;
      if (step === 1) {
        ok = mark($('#langFrom'), !!$('#langFrom').val()) & ok;
        var to = $('#langTo').val(), same = to && to === $('#langFrom').val();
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
        if (!$('input[name="payment"]').length) ok = false;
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

    /* ---------- Server errors ---------- */
    var FIELD = {
      source_language_id: ['#langFrom', 1], target_language_id: ['#langTo', 1], purpose: ['#purpose', 1], service: [null, 1],
      files: [null, 2], pages: [null, 2], words: ['#wordCount', 2],
      shipping_method: ['#shipSpeed', 3], ship_address: ['#shipAddress', 3], ship_city: ['#shipCity', 3], ship_zip: ['#shipZip', 3], ship_country: ['#shipCountry', 3],
      full_name: ['#fullName', 4], email: ['#email', 4], phone: ['#phone', 4], name_spelling: ['#nameSpelling', 4], notes: ['#notes', 4], terms: ['#terms', 4]
    };
    function showErrors(errors) {
      var firstStep = 5, general = [], fileErrors = [];
      $.each(errors, function (key, messages) {
        var base = key.split('.')[0], map = FIELD[base];
        var step = map ? map[1] : 4;
        firstStep = Math.min(firstStep, step);
        if (map && map[0]) {
          var $el = $(map[0]).addClass('is-invalid');
          $el.siblings('.invalid-feedback').first().text(messages[0]);
        } else if (step === 2) {
          fileErrors.push(messages[0]);
        } else {
          general.push(messages[0]);
        }
      });
      if (fileErrors.length) { $drop.addClass('is-invalid'); $err.html(fileErrors.map(escapeHtml).join('<br>')).show(); }
      $('#orderError').html(general.map(escapeHtml).join('<br>')).toggle(general.length > 0);
      goTo(firstStep > 4 ? 4 : firstStep, true);
    }

    /* ---------- Place order ---------- */
    $form.on('submit', function (e) {
      e.preventDefault();
      if (state.step !== 4 || !validate(4)) return;

      var data = new FormData($form[0]);
      data.delete('speed');
      data.set('rush', rush() ? '1' : '0');
      if (!$('#addHardCopy').is(':checked')) {
        ['shipping_method', 'ship_address', 'ship_city', 'ship_zip', 'ship_country'].forEach(function (k) { data.delete(k); });
      }
      if (service() === 'certified') data.delete('words');
      if (state.promo) data.set('promo_code', state.promo);
      state.files.forEach(function (f) {
        data.append('files[]', f.file);
        data.append('pages[]', String(f.pages));
      });

      var $btns = $('#submitBtn, #barNext').prop('disabled', true);
      $('#submitBtn').html('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>Placing order');
      $('#orderError').hide();

      $.ajax({
        url: $form.attr('action'),
        method: 'POST',
        data: data,
        processData: false,
        contentType: false,
        dataType: 'json',
        headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' }
      }).done(function (res) {
        if (res.redirect_url) {
          window.location.assign(res.redirect_url); // the payment page (card / PayPal)
          return;
        }
        $('#orderNumber').text(res.number);
        $('#trackLink').attr('href', res.track_url);
        $('#orderEmail').text(res.email);
        $('#orderEta').text(res.eta || formatEta(etaDate(rush())));
        if (res.bank) {
          var b = res.bank, rows = [];
          rows.push('Send <strong>' + escapeHtml(b.amount || res.total) + '</strong> by bank transfer, with the reference <strong>' + escapeHtml(b.reference || res.number) + '</strong>.');
          if (b.account_name) rows.push('Account name: ' + escapeHtml(b.account_name));
          if (b.bank_name) rows.push('Bank: ' + escapeHtml(b.bank_name));
          if (b.account_number) rows.push('Account number: ' + escapeHtml(b.account_number));
          if (b.routing_number) rows.push('Routing number: ' + escapeHtml(b.routing_number));
          if (b.iban) rows.push('IBAN: ' + escapeHtml(b.iban));
          if (b.swift) rows.push('SWIFT / BIC: ' + escapeHtml(b.swift));
          if (b.notes) rows.push(escapeHtml(b.notes));
          rows.push('Work starts when the transfer arrives.');
          $('#bankDetails').html(rows.join('<br>'));
          $('#bankBox').removeClass('d-none');
        }
        if (res.on_account) {
          $('#bankBox i').attr('class', 'fa-solid fa-file-invoice');
          $('#bankDetails').text("We've started on it. It will be on your company's next monthly invoice.");
          $('#bankBox').removeClass('d-none');
          $('#trackLink').text('View your order');
        }
        bootstrap.Modal.getOrCreateInstance(document.getElementById('successModal')).show();
      }).fail(function (xhr) {
        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
          showErrors(xhr.responseJSON.errors);
        } else if (xhr.status === 419) {
          showErrors({ form: ['Your session expired. Reload the page and try again.'] });
        } else if (xhr.status === 429) {
          showErrors({ form: ['Too many orders from this connection. Please wait a little and try again.'] });
        } else {
          showErrors({ form: ["Something went wrong and your order wasn't placed. Please try again, or call us."] });
        }
      }).always(function () {
        $btns.prop('disabled', false);
        $('#submitBtn').html('<i class="fa-solid fa-lock"></i>Place order');
      });
    });

    /* ---------- Live updates ---------- */
    $form.on('change input', 'input[name="service"], input[name="speed"], #wordCount, #addNotary, #addApostille, #addHardCopy, #shipSpeed', function () {
      if (this.name === 'service') syncWords();
      update();
    });
    $form.on('change', '#langFrom, #langTo', render);

    if (params.get('apostille') === '1') $('#addApostille').prop('checked', true).trigger('change');

    goTo(1, false);
    update();
  });

})(jQuery);
