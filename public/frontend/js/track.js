/* =============================================================
   Burok Translation — Track an order
   -------------------------------------------------------------
   The order is looked up on the server by its number and email
   (POST /track). After that, this browser session may download
   the delivered files, add documents and change notifications.
============================================================= */
(function ($) {
  'use strict';

  var ORDER_RE = /^BT-?\d{6}$/i;
  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  var STEPS = [
    { key: 'received', title: 'Order received', text: 'Payment confirmed and your files are safely stored.', icon: 'fa-inbox' },
    { key: 'checked', title: 'Files checked', text: 'We confirmed every page is readable and counted correctly.', icon: 'fa-list-check' },
    { key: 'translating', title: 'Translating', text: 'Your certified linguist is translating your document.', icon: 'fa-language' },
    { key: 'review', title: 'Second-linguist review', text: 'A second linguist is checking every name, date and number.', icon: 'fa-user-check' },
    { key: 'delivered', title: 'Certified and delivered', text: 'Your translation is ready to download below.', icon: 'fa-file-circle-check' }
  ];
  var HOUR = 3600000;

  function fmt(d) {
    return d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }) + ', ' +
      d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
  }
  function date(iso) { return iso ? new Date(iso) : null; }
  function storage(key, val) {
    try {
      if (val === undefined) return localStorage.getItem(key);
      localStorage.setItem(key, val);
    } catch (e) { return null; }
  }
  function escapeHtml(t) { return $('<div>').text(t == null ? '' : String(t)).html(); }

  $(function () {
    var $form = $('#trackForm');
    if (!$form.length) return;
    var CFG = window.BUROK_TRACK || {};
    var CSRF = $('meta[name="csrf-token"]').attr('content');
    var current = null, timer = null;
    var navH = function () { return ($('#mainNav').outerHeight() || 70); };

    function setError($el, bad) { $el.toggleClass('is-invalid', bad).closest('.field').toggleClass('has-error', bad); return !bad; }
    function toast(m) {
      $('#copyToast span').text(m); $('#copyToast').addClass('show');
      clearTimeout(toast.t); toast.t = setTimeout(function () { $('#copyToast').removeClass('show'); }, 2400);
    }
    function alertBox(kind, html) {
      $('#trackAlert').attr('class', 'auth-alert show ' + kind).html('<i class="fa-solid ' + (kind === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check') + '"></i><span>' + html + '</span>');
    }
    function post(url, data, opts) {
      return $.ajax($.extend({ url: url, method: 'POST', data: data, dataType: 'json', headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' } }, opts || {}));
    }

    function countdown() {
      var eta = current && date(current.eta);
      if (!current || current.stage === null || current.stage >= 4 || !eta) { $('#rCountdown').text(''); return; }
      var ms = eta - Date.now();
      if (ms <= 0) { $('#rCountdown').text('Any minute now'); return; }
      var h = Math.floor(ms / HOUR), m = Math.floor((ms % HOUR) / 60000);
      $('#rCountdown').html('<strong>' + h + 'h ' + m + 'm</strong><small>left</small>');
    }

    function render(o) {
      current = o;
      var stage = o.stage === null ? -1 : o.stage;
      var done = o.stage === 4;
      var times = o.step_times.map(date);

      $('#rNumber').text(o.number);
      $('#rBadge').text(done ? 'Delivered' : (o.cancelled ? 'Cancelled' : (o.awaiting_payment || o.awaiting_transfer ? 'Awaiting payment' : (stage === 0 ? 'Received' : 'In progress')))).toggleClass('is-done', done);

      if (o.cancelled) {
        $('#rEtaLabel').text('Cancelled'); $('#rEta').text('Contact us if this is a mistake.');
      } else if (o.awaiting_transfer) {
        $('#rEtaLabel').text('Waiting for your bank transfer'); $('#rEta').text('Work starts when it arrives');
      } else if (o.awaiting_payment) {
        $('#rEtaLabel').text('Payment not finished'); $('#rEta').text('Complete the payment to start');
      } else {
        $('#rEtaLabel').text(done ? 'Delivered' : 'Estimated delivery');
        var shown = done ? times[4] : date(o.eta);
        $('#rEta').text(shown ? fmt(shown) : '');
      }
      $('#rEtaBox').toggleClass('is-done', done);
      $('#rBar').css('width', (stage < 0 ? 0 : (stage + (done ? 1 : 0.5)) / STEPS.length * 100) + '%');

      $('#rSteps').html(STEPS.map(function (s, i) {
        var state = stage < 0 ? 'next' : (i < stage || done ? 'done' : (i === stage ? 'now' : 'next'));
        var when = state === 'done' && times[i] ? fmt(times[i]) : (state === 'now' ? 'In progress' : '');
        var extra = (s.key === 'translating' && state !== 'next' && o.linguist) ? '<span class="step-extra"><i class="fa-regular fa-user"></i>Linguist: ' + escapeHtml(o.linguist) + '</span>' : '';
        return '<li class="tstep is-' + state + '"><span class="tstep-dot"><i class="fa-solid ' + (state === 'done' ? 'fa-check' : s.icon) + '"></i></span>' +
          '<div class="tstep-body"><div class="tstep-head"><strong>' + s.title + '</strong><time>' + when + '</time></div><p>' + s.text + '</p>' + extra + '</div></li>';
      }).join(''));

      var files = o.files.map(function (f) {
        var pages = f.pages ? ', ' + f.pages + (f.pages === 1 ? ' page' : ' pages') : '';
        return '<li class="tfile"><span class="file-icon"><i class="fa-regular fa-file-pdf"></i></span><span class="file-meta"><strong>' + escapeHtml(f.name) + '</strong><small>Your original' + pages + '</small></span><span class="tfile-ok"><i class="fa-solid fa-check"></i>Uploaded</span></li>';
      });
      if (done && o.deliverables.length) {
        o.deliverables.forEach(function (f) {
          files.push('<li class="tfile"><span class="file-icon"><i class="fa-solid fa-file-circle-check"></i></span><span class="file-meta"><strong>' + escapeHtml(f.name) + '</strong><small>' + escapeHtml(f.kind) + ', ' + escapeHtml(f.size) + '</small></span>' +
            '<a class="tfile-ok" href="' + escapeHtml(f.url) + '"><i class="fa-solid fa-download"></i>Download</a></li>');
        });
      } else {
        files.push('<li class="tfile is-locked"><span class="file-icon"><i class="fa-solid fa-lock"></i></span><span class="file-meta"><strong>' + escapeHtml((o.service || 'Translation') + (o.to ? ' (' + o.to + ')' : '')) + '</strong><small>Available when your order is delivered</small></span></li>');
      }
      $('#rFiles').html(files.join(''));
      $('#rDownload').prop('disabled', !(done && o.deliverables.length));
      $('#rAddFiles').prop('hidden', !o.can_add_files);
      $('#rPay').prop('hidden', !(o.awaiting_payment && o.pay_gateway));

      var rows = [['Service', o.service], ['Languages', (o.from || '') + ' to ' + (o.to || '')], [o.service === 'Standard translation' ? 'Words' : 'Pages', o.quantity], ['Delivery', o.speed], ['Placed', o.placed ? fmt(date(o.placed)) : ''], ['Email', o.email]];
      if (o.shipment) {
        rows.push(['Printed copy', o.shipment.method + ', ' + o.shipment.status.toLowerCase() + (o.shipment.tracking_number ? ' (' + (o.shipment.courier ? o.shipment.courier + ' ' : '') + o.shipment.tracking_number + ')' : '')]);
      }
      $('#rDetails').html(rows.map(function (r) { return '<div><dt>' + r[0] + '</dt><dd></dd></div>'; }).join(''));
      $('#rDetails dd').each(function (i) { $(this).text(rows[i][1]); });
      if (o.shipment && o.shipment.tracking_url && /^https:\/\//.test(o.shipment.tracking_url)) {
        $('#rDetails dd').last().append(' ', $('<a>', { href: o.shipment.tracking_url, target: '_blank', rel: 'noopener', text: 'Track parcel' }));
      }

      $('#nEmail').prop('checked', !!o.notify_email);
      $('#nSms').prop('checked', !!o.notify_sms);
      $('#nMsg').removeClass('ok err').text('');

      countdown();
      clearInterval(timer); timer = setInterval(countdown, 30000);
      $('#trackResult').prop('hidden', false);
    }

    function show(o, scroll) {
      storage('burokLastOrder', o.number);
      render(o);
      if (scroll) window.scrollTo({ top: $('#trackResult').offset().top - navH() - 12, behavior: 'smooth' });
    }

    function track(number, email) {
      $('#trackAlert').attr('class', 'auth-alert');
      var $btn = $('#trackBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>Looking up your order');
      post($form.attr('action'), { order: number, email: email }).done(function (res) {
        show(res.data || res, true);
      }).fail(function (xhr) {
        $('#trackResult').prop('hidden', true);
        var msg = xhr.status === 429
          ? 'Too many tries. Please wait a few minutes and try again.'
          : 'We couldn\'t find an order with that number and email. Check both against your confirmation email, or <a href="/contact?topic=order">contact support</a>.';
        alertBox('error', msg);
      }).always(function () {
        $btn.prop('disabled', false).html('<i class="fa-solid fa-magnifying-glass"></i>Track order');
      });
    }

    /* normalise "bt482913" to "BT-482913" as people type */
    $('#tOrder').on('blur', function () {
      var v = $.trim(this.value).toUpperCase().replace(/\s/g, '');
      if (/^BT-?\d{6}$/.test(v)) v = 'BT-' + v.replace(/\D/g, '');
      this.value = v;
    });
    $form.on('input', '.is-invalid', function () { setError($(this), false); });

    $form.on('submit', function (e) {
      e.preventDefault();
      $('#tOrder').trigger('blur');
      var n = $.trim($('#tOrder').val()), m = $.trim($('#tEmail').val());
      var ok = setError($('#tOrder'), !ORDER_RE.test(n));
      ok = setError($('#tEmail'), !EMAIL_RE.test(m)) && ok;
      if (!ok) return;
      track(n, m);
    });

    /* add files (only while the order hasn't started translation) */
    $('#rAddFiles').on('click', function () { $('#addFilesInput').trigger('click'); });
    $('#addFilesInput').on('change', function () {
      if (!this.files.length || !current) return;
      var data = new FormData(), input = this;
      $.each(this.files, function (_, f) { data.append('files[]', f); });
      var $btn = $('#rAddFiles').prop('disabled', true);
      post(current.urls.files, data, { processData: false, contentType: false }).done(function (res) {
        render(res.order);
        toast(res.message);
      }).fail(function (xhr) {
        var errors = (xhr.responseJSON && xhr.responseJSON.errors) || {};
        var first = Object.keys(errors)[0];
        toast(first ? errors[first][0] : 'The files could not be added. Please try again.');
      }).always(function () {
        $btn.prop('disabled', false);
        input.value = '';
      });
    });

    $('#rDownload').on('click', function () {
      if (!current || !current.deliverables.length) return;
      var file = current.deliverables[0];
      toast('Your download is starting');
      window.location.assign(file.url);
    });

    $('#rPay').on('click', function () {
      if (!current) return;
      var $btn = $(this).prop('disabled', true);
      post(current.urls.pay, {}).done(function (res) {
        if (res.redirect_url) { window.location.assign(res.redirect_url); return; }
        render(res.order);
        var b = res.bank || {}, rows = ['Send <strong>' + escapeHtml(b.amount || '') + '</strong> by bank transfer with the reference <strong>' + escapeHtml(b.reference || current.number) + '</strong>.'];
        [['account_name', 'Account name'], ['bank_name', 'Bank'], ['account_number', 'Account number'], ['routing_number', 'Routing number'], ['iban', 'IBAN'], ['swift', 'SWIFT / BIC'], ['notes', '']].forEach(function (k) {
          if (b[k[0]]) rows.push((k[1] ? k[1] + ': ' : '') + escapeHtml(b[k[0]]));
        });
        rows.push('Work starts when the transfer arrives.');
        alertBox('success', rows.join('<br>'));
        window.scrollTo({ top: $('#trackAlert').offset().top - navH() - 12, behavior: 'smooth' });
      }).fail(function (xhr) {
        toast((xhr.responseJSON && xhr.responseJSON.message) || 'The payment could not start. Please try again.');
      }).always(function () { $btn.prop('disabled', false); });
    });

    $('#nEmail, #nSms').on('change', function () {
      if (!current) return;
      post(current.urls.notifications, { email: $('#nEmail').is(':checked') ? 1 : 0, sms: $('#nSms').is(':checked') ? 1 : 0 }).done(function (res) {
        current.notify_email = res.notify_email; current.notify_sms = res.notify_sms;
        $('#nSms').prop('checked', !!res.notify_sms);
        $('#nMsg').removeClass('err').addClass('ok').text(res.message);
      }).fail(function () {
        $('#nMsg').removeClass('ok').addClass('err').text('Could not save. Please try again.');
      });
    });

    /* opened from the confirmation or the payment page */
    if (CFG.flash) alertBox('success', escapeHtml(CFG.flash));
    if (CFG.flashError) alertBox('error', escapeHtml(CFG.flashError));
    if (CFG.initial) {
      show(CFG.initial, true);
    } else if (!$('#tOrder').val() && storage('burokLastOrder')) {
      $('#tOrder').val(storage('burokLastOrder'));
    }
  });
})(jQuery);
