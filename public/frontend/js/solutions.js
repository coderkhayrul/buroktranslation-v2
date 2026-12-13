/* =============================================================
   Burok Translation — Solutions pages
   (languages.html, documents.html, use-cases.html)
   One small directory filter shared by all three pages:
   search box, filter buttons, result count, empty state.
   Pages can be opened with ?q=word to pre-fill the search.
============================================================= */
(function ($) {
  'use strict';

  function directory(opts) {
    var $input = $(opts.search);
    var $items = $(opts.items);
    if (!$input.length || !$items.length) return;

    var state = { q: '', filter: 'all' };
    var $clear = $input.siblings('.sol-search-clear');

    function render() {
      var shown = 0;
      $items.each(function () {
        var $i = $(this);
        var okFilter = state.filter === 'all' || $i.data(opts.attr) === state.filter;
        var okSearch = !state.q || String($i.data('search')).indexOf(state.q) > -1;
        var ok = okFilter && okSearch;
        $i.toggleClass('d-none', !ok);
        if (ok) shown++;
      });
      $(opts.count).text(shown === $items.length ? 'Showing all ' + shown + ' ' + opts.noun : 'Showing ' + shown + ' of ' + $items.length + ' ' + opts.noun);
      $(opts.empty).toggle(shown === 0);
      $clear.prop('hidden', !state.q);
      if (opts.after) opts.after();
    }

    var t;
    $input.on('input', function () {
      var v = $.trim(this.value).toLowerCase();
      clearTimeout(t);
      t = setTimeout(function () { state.q = v; render(); }, 120);
    }).on('keydown', function (e) {
      if (e.key === 'Escape') { this.value = ''; state.q = ''; render(); }
    });
    $clear.on('click', function () { $input.val('').trigger('focus'); state.q = ''; render(); });

    $(opts.buttons).on('click', function () {
      $(opts.buttons).removeClass('active').attr('aria-pressed', 'false');
      $(this).addClass('active').attr('aria-pressed', 'true');
      state.filter = $(this).data(opts.attr);
      render();
    });

    var q = new URLSearchParams(window.location.search).get('q');
    if (q) { $input.val(q); state.q = q.toLowerCase(); }
    render();
  }

  $(function () {
    var navH = function () { return ($('#mainNav').outerHeight() || 70); };

    /* ---------- languages ---------- */
    directory({
      search: '#langSearch', items: '#langDir .lang-item', buttons: '[data-region].rv-filter',
      attr: 'region', count: '#langCount', empty: '#langNone', noun: 'languages',
      after: function () {
        // A–Z bar: dim letters with no visible language
        $('.az-btn').each(function () {
          var has = $('#langDir .lang-item:not(.d-none)[data-letter="' + $(this).data('letter') + '"]').length > 0;
          $(this).prop('disabled', !has);
        });
      }
    });
    $('.az-btn').on('click', function () {
      var $first = $('#langDir .lang-item:not(.d-none)[data-letter="' + $(this).data('letter') + '"]').first();
      if (!$first.length) return;
      window.scrollTo({ top: $first.offset().top - navH() - 90, behavior: 'smooth' });
      $first.addClass('flash');
      setTimeout(function () { $first.removeClass('flash'); }, 1400);
    });

    /* ---------- industries: open the tab named in the address (#legal etc.) ---------- */
    var $indTabs = $('.ind-tab');
    if ($indTabs.length) {
      var openFromHash = function (scroll) {
        var id = window.location.hash.replace('#', '');
        var $t = $indTabs.filter('[data-ind="' + id + '"]');
        if (!$t.length) return;
        bootstrap.Tab.getOrCreateInstance($t[0]).show();
        $t[0].scrollIntoView({ block: 'nearest', inline: 'center' });
        if (scroll) setTimeout(function () {
          window.scrollTo({ top: $('#industries').offset().top - navH() - 10, behavior: 'smooth' });
        }, 60);
      };
      $indTabs.on('shown.bs.tab', function () {
        history.replaceState(null, '', '#' + $(this).data('ind'));
        // keep the chosen chip in view on phones
        this.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
      });
      openFromHash(true);
      $(window).on('hashchange', function () { openFromHash(true); });
    }

    /* ---------- documents ---------- */
    directory({
      search: '#docSearch', items: '#docGrid .doc-card', buttons: '[data-cat].rv-filter',
      attr: 'cat', count: '#docCount', empty: '#docNone', noun: 'document types'
    });

    /* ---------- use cases ---------- */
    directory({
      search: '#useSearch', items: '#useGrid .use-card', buttons: '[data-ucat].rv-filter',
      attr: 'ucat', count: '#useCount', empty: '#useNone', noun: 'use cases'
    });
    // opened from the menu with #green-card etc: scroll below the sticky bar and highlight
    function goToCard() {
      var hash = window.location.hash;
      if (!hash || !/^#[\w-]+$/.test(hash) || !$(hash + '.use-card').length) return;
      var $c = $(hash).removeClass('d-none');
      setTimeout(function () {
        window.scrollTo({ top: $c.offset().top - navH() - 24, behavior: 'smooth' });
        $c.addClass('flash');
        setTimeout(function () { $c.removeClass('flash'); }, 1800);
      }, 80);
    }
    goToCard();
    $(window).on('hashchange', goToCard);
  });
})(jQuery);
