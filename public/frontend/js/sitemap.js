/* =============================================================
   Burok Translation — Sitemap (sitemap.html)
   Search across every page and section, and jump between groups.
============================================================= */
(function ($) {
  'use strict';

  $(function () {
    var $search = $('#smSearch');
    if (!$search.length) return;
    var $clear = $search.siblings('.sol-search-clear');
    var navH = function () { return ($('#mainNav').outerHeight() || 70); };

    function filter(q) {
      q = $.trim(q).toLowerCase();
      var shown = 0;
      $('.sm-page').each(function () {
        var $p = $(this);
        var subHits = 0;
        $p.find('.sm-sub').each(function () {
          var hit = !q || String($(this).data('search')).indexOf(q) > -1;
          $(this).toggleClass('d-none', !hit && !!q && !matchesPage($p, q));
          if (q && hit) subHits++;
        });
        var ok = !q || matchesPage($p, q) || subHits > 0;
        $p.toggleClass('d-none', !ok);
        if (ok) shown++;
      });
      $('.sm-group').each(function () {
        $(this).toggleClass('d-none', $(this).find('.sm-page:not(.d-none)').length === 0);
      });
      $('#smNone').toggle(shown === 0);
      $('#smCount').text(q ? shown + (shown === 1 ? ' page' : ' pages') + ' match "' + q + '"' : '');
      $clear.prop('hidden', !q);
      $('.sm-jumps').toggleClass('is-searching', !!q);
    }
    function matchesPage($p, q) { return String($p.data('search')).indexOf(q) > -1; }

    var t;
    $search.on('input', function () { var v = this.value; clearTimeout(t); t = setTimeout(function () { filter(v); }, 120); })
           .on('keydown', function (e) { if (e.key === 'Escape') { this.value = ''; filter(''); } });
    $clear.on('click', function () { $search.val('').trigger('focus'); filter(''); });

    $('.sm-jump').on('click', function (e) {
      e.preventDefault();
      if ($search.val()) { $search.val(''); filter(''); }
      var $g = $($(this).attr('href'));
      window.scrollTo({ top: $g.offset().top - navH() - 16, behavior: 'smooth' });
    });

    filter('');
  });
})(jQuery);
