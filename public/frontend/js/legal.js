/* =============================================================
   Burok Translation — Legal pages (refund-policy.html, privacy-policy.html)
   Common behaviour for every policy page: table of contents,
   section highlighting, copy section link and print.
============================================================= */
(function ($) {
  'use strict';

  $(function () {
    var $body = $('#legalBody');
    if (!$body.length) return;

    function navH() { return ($('#mainNav').outerHeight() || 70); }
    var $secs = $body.find('.legal-sec');

    /* table of contents */
    var $toc = $('[data-toc]');
    $secs.each(function () {
      var label = $(this).find('h2').clone().children().remove().end().text().trim();
      $toc.append('<li><a href="#' + this.id + '">' + $('<span>').text(label).html() + '</a></li>');
    });
    $toc.on('click', 'a', function (e) {
      e.preventDefault();
      var id = $(this).attr('href');
      // close the list first on phones, so the page doesn't shift after we scroll
      if ($(window).width() < 992) $(this).closest('details').removeAttr('open');
      window.scrollTo({ top: $(id).offset().top - navH() - 20, behavior: 'smooth' });
      history.replaceState(null, '', id);
    });

    /* on phones the contents list starts closed, like an app menu */
    if ($(window).width() < 992) $('.legal-toc').removeAttr('open');

    /* highlight the section being read */
    var ticking = false;
    function spy() {
      ticking = false;
      var y = navH() + 80, current = $secs.first().attr('id');
      $secs.each(function () { if (this.getBoundingClientRect().top <= y) current = this.id; });
      $toc.find('a').removeClass('active').filter('[href="#' + current + '"]').addClass('active');
    }
    $(window).on('scroll resize', function () { if (!ticking) { ticking = true; requestAnimationFrame(spy); } });
    spy();

    /* copy a link to a section */
    var timer;
    function toast(msg) {
      $('#copyToast span').text(msg);
      $('#copyToast').addClass('show');
      clearTimeout(timer);
      timer = setTimeout(function () { $('#copyToast').removeClass('show'); }, 2200);
    }
    $body.on('click', '.anchor-link', function (e) {
      e.preventDefault();
      var link = window.location.href.split('#')[0] + $(this).attr('href');
      history.replaceState(null, '', $(this).attr('href'));
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(link).then(function () { toast('Section link copied'); }, function () { toast('Copy the address bar to share this section'); });
      } else {
        toast('Copy the address bar to share this section');
      }
    });

    /* print or save as PDF */
    $('[data-print]').on('click', function () { window.print(); });

    /* opened with a section link: scroll below the sticky navigation */
    if (window.location.hash && $(window.location.hash).length) {
      setTimeout(function () { window.scrollTo(0, $(window.location.hash).offset().top - navH() - 20); }, 50);
    }
  });
})(jQuery);
