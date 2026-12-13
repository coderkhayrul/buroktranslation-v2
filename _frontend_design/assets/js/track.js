/* =============================================================
   Burok Translation — Track an order (track.html)
   -------------------------------------------------------------
   DEMO DATA: lookUp() below invents an order from its number so
   the page can be seen working. Replace lookUp() with a request to
   your server, e.g. GET /api/orders/{number}?email=..., and return
   an object with the same fields.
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
    { key: 'delivered', title: 'Certified and delivered', text: 'Your signed PDF has been emailed to you.', icon: 'fa-file-circle-check' }
  ];
  var HOUR = 3600000;

  function fmt(d) {
    return d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }) + ', ' +
      d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
  }
  function storage(key, val) {
    try {
      if (val === undefined) return localStorage.getItem(key);
      localStorage.setItem(key, val);
    } catch (e) { return null; }
  }

  /* ---------- demo look-up (replace with your API) ---------- */
  function lookUp(number, email, fresh) {
    var digits = number.replace(/\D/g, '');
    if (/^000/.test(digits)) return null;                        // shows the "not found" state
    var sum = digits.split('').reduce(function (s, d) { return s + +d; }, 0);
    var stage = fresh ? 0 : (digits === '482913' ? 3 : sum % 5);
    var placed = new Date(Date.now() - (fresh ? 0.05 : [0.4, 2, 7, 15, 30][stage]) * HOUR);
    var pages = 1 + (sum % 3);
    var langs = [['Spanish', 'English'], ['Bengali', 'English'], ['Arabic', 'English'], ['Chinese (Simplified)', 'English'], ['Portuguese', 'English']][sum % 5];
    var stepTimes = [0, 0.3, 1.2, 14, 22].map(function (h) { return new Date(placed.getTime() + h * HOUR); });
    return {
      number: 'BT-' + digits,
      email: email,
      service: 'Certified translation',
      from: langs[0], to: langs[1],
      pages: pages,
      speed: 'Standard, 24 hours',
      placed: placed,
      eta: new Date(placed.getTime() + 24 * HOUR),
      stage: stage,
      stepTimes: stepTimes,
      linguist: ['Elena M.', 'Imran K.', 'Leila A.', 'Wei C.', 'Ana P.'][sum % 5],
      files: [{ name: langs[0].split(' ')[0].toLowerCase() + '-birth-certificate.pdf', pages: pages }]
    };
  }

  $(function () {
    var $form = $('#trackForm');
    if (!$form.length) return;
    var current = null, timer = null;
    var navH = function () { return ($('#mainNav').outerHeight() || 70); };

    function setError($el, bad) { $el.toggleClass('is-invalid', bad).closest('.field').toggleClass('has-error', bad); return !bad; }
    function toast(m) {
      $('#copyToast span').text(m); $('#copyToast').addClass('show');
      clearTimeout(toast.t); toast.t = setTimeout(function () { $('#copyToast').removeClass('show'); }, 2400);
    }

    function countdown() {
      if (!current || current.stage >= 4) { $('#rCountdown').text(''); return; }
      var ms = current.eta - Date.now();
      if (ms <= 0) { $('#rCountdown').text('Any minute now'); return; }
      var h = Math.floor(ms / HOUR), m = Math.floor((ms % HOUR) / 60000);
      $('#rCountdown').html('<strong>' + h + 'h ' + m + 'm</strong><small>left</small>');
    }

    function render(o) {
      current = o;
      var done = o.stage >= 4;
      $('#rNumber').text(o.number);
      $('#rBadge').text(done ? 'Delivered' : (o.stage === 0 ? 'Received' : 'In progress')).toggleClass('is-done', done);
      $('#rEtaLabel').text(done ? 'Delivered' : 'Estimated delivery');
      $('#rEta').text(fmt(done ? o.stepTimes[4] : o.eta));
      $('#rEtaBox').toggleClass('is-done', done);
      $('#rBar').css('width', ((o.stage + (done ? 1 : 0.5)) / STEPS.length * 100) + '%');

      $('#rSteps').html(STEPS.map(function (s, i) {
        var state = i < o.stage || done ? 'done' : (i === o.stage ? 'now' : 'next');
        var when = state === 'done' ? fmt(o.stepTimes[i]) : (state === 'now' ? 'In progress' : '');
        var extra = (s.key === 'translating' && state !== 'next') ? '<span class="step-extra"><i class="fa-regular fa-user"></i>Linguist: ' + o.linguist + '</span>' : '';
        return '<li class="tstep is-' + state + '"><span class="tstep-dot"><i class="fa-solid ' + (state === 'done' ? 'fa-check' : s.icon) + '"></i></span>' +
          '<div class="tstep-body"><div class="tstep-head"><strong>' + s.title + '</strong><time>' + when + '</time></div><p>' + s.text + '</p>' + extra + '</div></li>';
      }).join(''));

      var files = o.files.map(function (f) {
        return '<li class="tfile"><span class="file-icon"><i class="fa-regular fa-file-pdf"></i></span><span class="file-meta"><strong></strong><small>Your original, ' + f.pages + (f.pages === 1 ? ' page' : ' pages') + '</small></span><span class="tfile-ok"><i class="fa-solid fa-check"></i>Uploaded</span></li>';
      });
      files.push('<li class="tfile' + (done ? '' : ' is-locked') + '"><span class="file-icon"><i class="fa-solid ' + (done ? 'fa-file-circle-check' : 'fa-lock') + '"></i></span><span class="file-meta"><strong>Certified translation (' + o.to + ')</strong><small>' + (done ? 'Signed PDF, ready to download' : 'Available when your order is delivered') + '</small></span></li>');
      $('#rFiles').html(files.join(''));
      $('#rFiles .tfile').each(function (i) { if (o.files[i]) $(this).find('strong').text(o.files[i].name); });
      $('#rDownload').prop('disabled', !done);
      $('#rAddFiles').prop('hidden', o.stage > 1);

      var rows = [['Service', o.service], ['Languages', o.from + ' to ' + o.to], ['Pages', o.pages], ['Delivery', o.speed], ['Placed', fmt(o.placed)], ['Email', o.email]];
      $('#rDetails').html(rows.map(function (r) { return '<div><dt>' + r[0] + '</dt><dd></dd></div>'; }).join(''));
      $('#rDetails dd').each(function (i) { $(this).text(rows[i][1]); });

      countdown();
      clearInterval(timer); timer = setInterval(countdown, 30000);
      $('#trackResult').prop('hidden', false);
    }

    function track(number, email, fresh, scroll) {
      $('#trackAlert').attr('class', 'auth-alert');
      var $btn = $('#trackBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>Looking up your order');
      setTimeout(function () {
        $btn.prop('disabled', false).html('<i class="fa-solid fa-magnifying-glass"></i>Track order');
        var o = lookUp(number, email, fresh);
        if (!o) {
          $('#trackResult').prop('hidden', true);
          $('#trackAlert').attr('class', 'auth-alert show error')
            .html('<i class="fa-solid fa-circle-exclamation"></i><span>We couldn\'t find an order with that number and email. Check both against your confirmation email, or <a href="contact.html?topic=order">contact support</a>.</span>');
          return;
        }
        storage('burokLastOrder', o.number);
        render(o);
        if (scroll) window.scrollTo({ top: $('#trackResult').offset().top - navH() - 12, behavior: 'smooth' });
      }, 700);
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
      track(n, m, false, true);
    });

    $('#trackDemo').on('click', function () {
      $('#tOrder').val('BT-482913');
      if (!$('#tEmail').val()) $('#tEmail').val('maria@example.com');
      $form.trigger('submit');
    });

    /* add files (only while the order hasn't started translation) */
    $('#rAddFiles').on('click', function () { $('#addFilesInput').trigger('click'); });
    $('#addFilesInput').on('change', function () {
      if (!this.files.length || !current) return;
      $.each(this.files, function (_, f) { current.files.push({ name: f.name, pages: 1 }); });
      render(current);
      toast(this.files.length + (this.files.length === 1 ? ' file added. We\'ll confirm any price change by email.' : ' files added. We\'ll confirm any price change by email.'));
      this.value = '';
    });

    $('#rDownload').on('click', function () {
      // Replace with the signed download URL from your server.
      toast('Your download is starting');
    });

    $('#nEmail, #nSms').on('change', function () {
      $('#nMsg').addClass('ok').text('Update settings saved.');
    });

    /* from the order confirmation: track.html?order=BT-123456&email=...&new=1 */
    var p = new URLSearchParams(window.location.search);
    if (p.get('order')) {
      $('#tOrder').val(p.get('order')); $('#tEmail').val(p.get('email') || '');
      if (ORDER_RE.test(p.get('order')) && EMAIL_RE.test(p.get('email') || '')) track(p.get('order'), p.get('email'), p.get('new') === '1', true);
    } else if (storage('burokLastOrder')) {
      $('#tOrder').val(storage('burokLastOrder'));
    }
  });
})(jQuery);
