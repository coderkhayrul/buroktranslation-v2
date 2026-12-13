/* =============================================================
   Burok Translation — FAQ (faq.html)
   Search across every answer, topic navigation, deep links to a
   question (faq.html#q-...), helpful votes and copy link.
============================================================= */
(function ($) {
  'use strict';

  $(function () {
    var $items = $('.faq-item');
    if (!$items.length) return;
    var navH = function () { return ($('#mainNav').outerHeight() || 70); };
    var $search = $('#faqSearch'), $clear = $search.siblings('.sol-search-clear');

    // keep each question's plain text for highlighting
    $items.each(function () {
      var $b = $(this).find('.accordion-button');
      $(this).data('q', $b.text()).data('text', $(this).text().toLowerCase());
    });

    function escapeRe(s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }
    function highlight($item, q) {
      var $b = $item.find('.accordion-button'), text = $item.data('q');
      if (!q) { $b.text(text); return; }
      var safe = $('<span>').text(text).html();
      $b.html(safe.replace(new RegExp('(' + escapeRe($('<span>').text(q).html()) + ')', 'ig'), '<mark>$1</mark>'));
    }

    function filter(q) {
      q = $.trim(q).toLowerCase();
      var shown = 0;
      $items.each(function () {
        var $i = $(this), ok = !q || $i.data('text').indexOf(q) > -1;
        $i.toggleClass('d-none', !ok);
        highlight($i, q);
        if (ok) shown++;
      });
      $('.faq-group').each(function () {
        $(this).toggleClass('d-none', $(this).find('.faq-item:not(.d-none)').length === 0);
      });
      $('#faqNone').toggle(shown === 0);
      $('#faqCount').text(q ? shown + (shown === 1 ? ' answer' : ' answers') + ' for "' + q + '"' : '');
      $clear.prop('hidden', !q);
      $('.faq-cats-section').toggleClass('is-searching', !!q);
      // a short list of results opens straight away
      if (q && shown > 0 && shown <= 3) {
        $items.filter(':not(.d-none)').find('.accordion-collapse').each(function () {
          bootstrap.Collapse.getOrCreateInstance(this, { toggle: false }).show();
        });
      }
    }

    var t;
    $search.on('input', function () { var v = this.value; clearTimeout(t); t = setTimeout(function () { filter(v); }, 150); })
           .on('keydown', function (e) {
             if (e.key === 'Escape') { this.value = ''; filter(''); }
             if (e.key === 'Enter') { e.preventDefault(); window.scrollTo({ top: $('.faq-main').offset().top - navH(), behavior: 'smooth' }); }
           });
    $clear.on('click', function () { $search.val('').trigger('focus'); filter(''); });
    $('.faq-popular [data-term]').on('click', function () {
      $search.val($(this).data('term'));
      filter($(this).data('term'));
      window.scrollTo({ top: $('.faq-main').offset().top - navH(), behavior: 'smooth' });
    });

    /* topic cards and side links */
    $('.faq-cat, .faq-side a[data-cat]').on('click', function (e) {
      e.preventDefault();
      if ($search.val()) { $search.val(''); filter(''); }
      var $g = $('#cat-' + $(this).data('cat'));
      window.scrollTo({ top: $g.offset().top - navH() - 16, behavior: 'smooth' });
      history.replaceState(null, '', '#cat-' + $(this).data('cat'));
    });
    var ticking = false;
    function spy() {
      ticking = false;
      var y = navH() + 120, cur = null;
      $('.faq-group:not(.d-none)').each(function () { if (this.getBoundingClientRect().top <= y) cur = $(this).data('cat'); });
      $('.faq-side a[data-cat]').removeClass('active').filter('[data-cat="' + cur + '"]').addClass('active');
    }
    $(window).on('scroll resize', function () { if (!ticking) { ticking = true; requestAnimationFrame(spy); } });
    spy();

    /* deep links: #q-question opens it, #cat-topic scrolls to it */
    function openHash() {
      var h = window.location.hash;
      if (!/^#(q|cat)-[\w-]+$/.test(h) || !$(h).length) return;
      if (h.indexOf('#q-') === 0) bootstrap.Collapse.getOrCreateInstance($(h).find('.accordion-collapse')[0], { toggle: false }).show();
      setTimeout(function () { window.scrollTo({ top: $(h).offset().top - navH() - 16, behavior: 'smooth' }); }, 120);
    }
    openHash();
    $(window).on('hashchange', openHash);

    /* helpful votes */
    $('.faq-helpful').on('click', 'button', function () {
      var yes = $(this).data('vote') === 'yes';
      $(this).closest('.faq-helpful').html(yes ? '<i class="fa-solid fa-circle-check"></i>Thanks for your feedback'
        : '<i class="fa-solid fa-circle-check"></i>Thanks. <a href="contact.html">Tell us what was missing</a>');
    });

    /* copy link to a question */
    var tt;
    function toast(m) {
      $('#copyToast span').text(m); $('#copyToast').addClass('show');
      clearTimeout(tt); tt = setTimeout(function () { $('#copyToast').removeClass('show'); }, 2200);
    }
    $('.faq-copy').on('click', function () {
      var link = window.location.href.split('#')[0] + '#' + $(this).data('q');
      history.replaceState(null, '', '#' + $(this).data('q'));
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(link).then(function () { toast('Link copied'); }, function () { toast('Copy the address bar to share'); });
      } else { toast('Copy the address bar to share'); }
    });

    var q = new URLSearchParams(window.location.search).get('q');
    if (q) { $search.val(q); filter(q); } else { filter(''); }
  });
})(jQuery);
