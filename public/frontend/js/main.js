/* =============================================================
   Burok Translation — Main script (shared by all pages)
   Requires: jQuery 3.x, Bootstrap 5 bundle
============================================================= */
(function ($) {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  $(function () {

    /* ---------- 1. Sticky navbar: shadow + compact on scroll ---------- */
    var $nav = $('#mainNav');
    var $toTop = $('#backToTop');

    function onScroll() {
      var y = $(window).scrollTop();
      $nav.toggleClass('scrolled', y > 40);
      $toTop.toggleClass('show', y > 600);
    }
    $(window).on('scroll', onScroll);
    onScroll();

    /* ---------- 2. Drawer menu (tablet & mobile) ---------- */
    var drawerEl = document.getElementById('navMenu');

    $(drawerEl).on('show.bs.offcanvas', function () { $('body').addClass('drawer-open'); })
               .on('hidden.bs.offcanvas', function () { $('body').removeClass('drawer-open'); });

    // close the drawer after choosing an in-page link
    $('#navMenu').on('click', 'a[href^="#"]:not(.dropdown-toggle)', function () {
      if ($(window).width() < 992 && drawerEl.classList.contains('show')) {
        bootstrap.Offcanvas.getOrCreateInstance(drawerEl).hide();
      }
    });
    // if the screen grows to desktop while the drawer is open, close it cleanly
    $(window).on('resize', function () {
      if ($(window).width() >= 992 && drawerEl && drawerEl.classList.contains('show')) {
        bootstrap.Offcanvas.getOrCreateInstance(drawerEl).hide();
      }
    });

    /* ---------- 2a. Services bottom sheet (phones) ---------- */
    var sheetEl = document.getElementById('servicesSheet');
    if (sheetEl) {
      var sheet = bootstrap.Offcanvas.getOrCreateInstance(sheetEl);

      // choosing an item closes the sheet, then scrolls to its section
      $(sheetEl).on('click', 'a[href^="#"]', function (e) {
        var target = $(this).attr('href');
        e.preventDefault();
        $(sheetEl).one('hidden.bs.offcanvas', function () {
          var $t = $(target);
          if ($t.length) window.scrollTo({ top: $t.offset().top - 70, behavior: 'smooth' });
        });
        sheet.hide();
      });

      // drag the handle down to close, like a native sheet
      var startY = null, dy = 0;
      $(sheetEl).find('.sheet-handle, .offcanvas-header').on('touchstart', function (e) {
        startY = e.originalEvent.touches[0].clientY; dy = 0;
        $(sheetEl).addClass('dragging');
      }).on('touchmove', function (e) {
        if (startY === null) return;
        dy = Math.max(0, e.originalEvent.touches[0].clientY - startY);
        sheetEl.style.transform = 'translateY(' + dy + 'px)';
      }).on('touchend touchcancel', function () {
        $(sheetEl).removeClass('dragging');
        sheetEl.style.transform = '';
        if (dy > 90) sheet.hide();
        startY = null;
      });

      // the sheet is for phones only: close it if the screen widens
      $(window).on('resize', function () {
        if ($(window).width() >= 768 && sheetEl.classList.contains('show')) sheet.hide();
      });
    }

    /* ---------- 2b. App tab bar: highlight the section in view ---------- */
    var $tabs = $('.app-tabbar [data-spy]');
    function spyTabs() {
      if (!$tabs.length || !$('.app-tabbar').is(':visible')) return;
      var y = $(window).scrollTop() + $(window).height() * 0.35;
      var current = '#home';
      $tabs.each(function () {
        var $sec = $($(this).data('spy'));
        if ($sec.length && $sec.offset().top <= y) current = $(this).data('spy');
      });
      $tabs.removeClass('active').filter('[data-spy="' + current + '"]').addClass('active');
    }
    $(window).on('scroll resize', spyTabs);
    spyTabs();

    /* ---------- 2c. Footer link groups collapse on phones ---------- */
    $('.footer-title').on('click keydown', function (e) {
      if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
      if ($(window).width() >= 768) return;
      e.preventDefault();
      $(this).toggleClass('open').attr('aria-expanded', $(this).hasClass('open'))
             .next('.footer-links').stop(true).slideToggle(220);
    });
    $(window).on('resize', function () {
      if ($(window).width() >= 768) {
        $('.footer-links').css('display', '');
        $('.footer-title').removeClass('open');
      }
    });

    /* ---------- 3. Hero: cycle source document language ---------- */
    var docs = [
      { code: 'ES', title: 'Acta de Nacimiento', pair: 'Spanish to English', place: 'Guadalajara, Mexico' },
      { code: 'DE', title: 'Geburtsurkunde', pair: 'German to English', place: 'Munich, Germany' },
      { code: 'BN', title: 'জন্ম নিবন্ধন সনদ', pair: 'Bengali to English', place: 'Dhaka, Bangladesh' },
      { code: 'AR', title: 'شهادة ميلاد', pair: 'Arabic to English', place: 'Amman, Jordan' },
      { code: 'JA', title: '出生証明書', pair: 'Japanese to English', place: 'Osaka, Japan' },
      { code: 'FR', title: 'Acte de Naissance', pair: 'French to English', place: 'Lyon, France' }
    ];
    var docIndex = 0;
    var $srcTitle = $('#srcTitle'), $srcCode = $('#srcLangCode'), $pair = $('#pairText'), $place = $('#docPlace');

    if ($srcTitle.length && !reduceMotion) {
      setInterval(function () {
        docIndex = (docIndex + 1) % docs.length;
        var d = docs[docIndex];
        $srcTitle.addClass('swap');
        $pair.parent().css('opacity', .4);
        setTimeout(function () {
          $srcTitle.text(d.title).removeClass('swap');
          $srcCode.text(d.code);
          $pair.text(d.pair).parent().css('opacity', 1);
          $place.text(d.place);
        }, 350);
      }, 3200);
    }

    /* ---------- 4. Reveal on scroll + counters + steps ---------- */
    function animateCounter($el) {
      var target = parseInt($el.data('target'), 10) || 0;
      if (reduceMotion) { $el.text(target.toLocaleString()); return; }
      $({ n: 0 }).animate({ n: target }, {
        duration: 1800,
        easing: 'swing',
        step: function (now) { $el.text(Math.floor(now).toLocaleString()); },
        complete: function () { $el.text(target.toLocaleString()); }
      });
    }

    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          var $t = $(entry.target);
          $t.addClass('in-view');
          if ($t.hasClass('counter')) animateCounter($t);
          io.unobserve(entry.target);
        });
      }, { threshold: 0.2, rootMargin: '0px 0px -40px 0px' });

      $('.reveal, .counter, #steps').each(function () { io.observe(this); });
    } else {
      $('.reveal, #steps').addClass('in-view');
      $('.counter').each(function () { animateCounter($(this)); });
    }

    /* ---------- 4b. How it works: step switcher ---------- */
    var $hiw = $('#steps.hiw');
    if ($hiw.length) {
      var $hiwTabs = $hiw.find('.hiw-step');
      var $hiwPanes = $hiw.find('.hiw-pane');
      var $hiwDots = $hiw.find('.hiw-dots span');
      var hiwLast = $hiwTabs.length - 1;
      var hiwCurrent = 0;

      var showStep = function (i, focus) {
        if (i < 0 || i > hiwLast) return;
        hiwCurrent = i;
        $hiwTabs.each(function (n) {
          $(this).toggleClass('is-active', n === i).toggleClass('is-done', n < i)
            .attr({ 'aria-selected': n === i ? 'true' : 'false', tabindex: n === i ? '0' : '-1' });
        });
        $hiwPanes.removeClass('is-active').attr('hidden', true).eq(i).removeAttr('hidden').addClass('is-active');
        $hiwDots.removeClass('is-active').eq(i).addClass('is-active');
        $hiw.find('.hiw-arrow[data-dir="-1"]').prop('disabled', i === 0);
        $hiw.find('.hiw-arrow[data-dir="1"]').prop('disabled', i === hiwLast);
        // The connector fills up to the active step (centre of first to centre of last column).
        $hiw[0].style.setProperty('--hiw-progress', (hiwLast ? (i / hiwLast) * 100 : 100) + '%');
        if (focus) $hiwTabs.eq(i).trigger('focus');
      };

      $hiwTabs.on('click', function () { showStep($hiwTabs.index(this), false); });
      $hiwTabs.on('keydown', function (e) {
        var keys = { ArrowRight: hiwCurrent + 1, ArrowDown: hiwCurrent + 1, ArrowLeft: hiwCurrent - 1, ArrowUp: hiwCurrent - 1, Home: 0, End: hiwLast };
        if (!(e.key in keys)) return;
        e.preventDefault();
        showStep(Math.max(0, Math.min(hiwLast, keys[e.key])), true);
      });
      $hiw.find('.hiw-arrow').on('click', function () { showStep(hiwCurrent + parseInt($(this).data('dir'), 10), false); });

      showStep(0, false);
    }

    /* ---------- 5. Language search filter ---------- */
    // Popular languages show by default; the rest ([data-lang-extra]) appear only when they match a search.
    $('#langSearch').on('input', function () {
      var q = $.trim($(this).val()).toLowerCase();
      var shown = 0;
      $('#langGrid .lang-col').each(function () {
        var match = q === '' ? !$(this).is('[data-lang-extra]') : $(this).text().toLowerCase().indexOf(q) > -1;
        $(this).toggleClass('d-none', !match);
        if (match) shown++;
      });
      $('#langEmpty').toggle(shown === 0);
    });

    /* ---------- 6. Reviews slider ---------- */
    var $track = $('#reviewTrack');
    var $prev = $('#revPrev'), $next = $('#revNext');

    function cardStep() {
      var $card = $track.children().first();
      return $card.outerWidth() + parseInt($track.css('column-gap') || 24, 10);
    }
    function updateArrows() {
      var el = $track[0];
      if (!el) return;
      $prev.prop('disabled', el.scrollLeft <= 4);
      $next.prop('disabled', el.scrollLeft + el.clientWidth >= el.scrollWidth - 4);
    }
    $prev.on('click', function () { $track[0].scrollBy({ left: -cardStep(), behavior: 'smooth' }); });
    $next.on('click', function () { $track[0].scrollBy({ left: cardStep(), behavior: 'smooth' }); });
    $track.on('scroll', updateArrows);
    $(window).on('resize', updateArrows);
    updateArrows();

    // gentle autoplay that pauses on hover/touch
    var autoTimer, paused = false;
    $track.on('mouseenter touchstart focusin', function () { paused = true; })
          .on('mouseleave', function () { paused = false; });
    if (!reduceMotion && $track.length) {
      autoTimer = setInterval(function () {
        if (paused) return;
        var el = $track[0];
        if (el.scrollLeft + el.clientWidth >= el.scrollWidth - 4) {
          el.scrollTo({ left: 0, behavior: 'smooth' });
        } else {
          el.scrollBy({ left: cardStep(), behavior: 'smooth' });
        }
      }, 5500);
    }

    /* ---------- 7. Quote calculator ---------- */
    // Rates come from Settings -> Pricing via data-rates on the form; the numbers below are only a fallback.
    var RATES = $.extend({ certified: 22, standard: 0.08, minimum: 25 }, $('#quoteForm').data('rates') || {});
    var PRICE = { certified: RATES.certified, standard: RATES.standard };
    var orderUrl = $('#quoteForm').data('order-url') || 'order.html';
    var $amount = $('#qAmount'), $total = $('#qTotal'), $label = $('#qAmountLabel');

    function currentService() { return $('input[name="qService"]:checked').val(); }

    function calcQuote() {
      var service = currentService();
      var qty = Math.max(1, parseInt($amount.val(), 10) || 1);
      var speed = parseFloat($('#qSpeed').val()) || 1;
      var total = PRICE[service] * qty * speed;
      if (service === 'standard') total = Math.max(total, RATES.minimum); // minimum order
      $('#quoteForm .addon input:checked').each(function () { total += parseFloat($(this).val()) || 0; });
      $('#qContinue').attr('href', orderUrl + '?' + $.param({
        service: service, from: $('#qFrom').val(), to: $('#qTo').val(), qty: qty,
        speed: speed > 1 ? 'rush' : 'standard', notary: $('#qNotary').is(':checked') ? 1 : 0,
        apostille: $('#qApostille').is(':checked') ? 1 : 0
      }));
      $total.text('$' + total.toFixed(2)).removeClass('bump');
      void $total[0].offsetWidth; // restart animation
      $total.addClass('bump');
    }

    $('input[name="qService"]').on('change', function () {
      if (currentService() === 'standard') {
        $label.text('Number of words');
        $amount.val(500).attr('step', 50);
      } else {
        $label.text('Number of pages');
        $amount.val(1).attr('step', 1);
      }
      calcQuote();
    });

    $('#quoteForm .qty-btn').on('click', function () {
      var stepSize = parseInt($amount.attr('step'), 10) || 1;
      var v = (parseInt($amount.val(), 10) || 0) + $(this).data('step') * stepSize;
      $amount.val(Math.max(1, v));
      calcQuote();
    });
    if ($('#quoteForm').length) { $('#qAmount, #qSpeed, #qFrom, #qTo, #quoteForm .addon input').on('input change', calcQuote); calcQuote(); }
    $('#quoteForm').on('submit', function (e) { e.preventDefault(); });

    /* ---------- 8. Newsletter ---------- */
    $('#newsletterForm').on('submit', function (e) {
      e.preventDefault();
      var $input = $('#newsEmail'), $msg = $('#newsMsg');
      var email = $.trim($input.val());
      var $form = $(this), $btn = $form.find('[type="submit"]');
      var valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
      $input.toggleClass('is-invalid', !valid);
      if (!valid) {
        $msg.removeClass('ok').addClass('err').text('Enter a valid email address, like name@example.com.');
        return;
      }
      if (!$form.attr('action')) { // static design page: no endpoint
        $msg.removeClass('err').addClass('ok').text('Subscribed. Check your inbox to confirm.');
        $input.val('');
        return;
      }
      $btn.prop('disabled', true);
      $.ajax({ url: $form.attr('action'), method: 'POST', data: $form.serialize(), dataType: 'json' })
        .done(function (res) {
          $msg.removeClass('err').addClass('ok').text(res.message || 'Subscribed.');
          $input.val('');
        })
        .fail(function (xhr) {
          var errors = xhr.responseJSON && xhr.responseJSON.errors;
          var text = errors ? (errors.email || errors.website || [])[0] : null;
          if (xhr.status === 429) text = 'Too many attempts. Please try again in a minute.';
          $input.toggleClass('is-invalid', xhr.status === 422);
          $msg.removeClass('ok').addClass('err').text(text || 'Something went wrong. Please try again.');
        })
        .always(function () { $btn.prop('disabled', false); });
    });

    /* ---------- 9. Footer year ---------- */
    $('#year').text(new Date().getFullYear());
  });

})(jQuery);
