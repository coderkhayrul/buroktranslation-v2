/* =============================================================
   Burok Translation — Service pages (certified.html, standard.html)
   Certified: sample certificate hotspots.
   Standard: live word counter and price.
============================================================= */
(function ($) {
  'use strict';

  $(function () {

    /* ---------- Sample certificate: link list items and markers ---------- */
    var $items = $('.annot-list li'), $spots = $('.hotspot');
    if ($items.length) {
      function light(n) {
        $items.removeClass('on').filter('[data-spot="' + n + '"]').addClass('on');
        $spots.removeClass('on').filter('[data-spot="' + n + '"]').addClass('on');
      }
      $items.attr('tabindex', 0)
        .on('mouseenter focus click', function () { light($(this).data('spot')); });
      $spots.on('mouseenter click', function () { light($(this).data('spot')); });
      light(1);
    }

    /* ---------- Word counter (text never leaves the browser) ---------- */
    var $text = $('#wcText');
    if (!$text.length) return;

    var CFG = $.extend({ word: 0.08, minStandard: 25, orderUrl: 'order.html' }, window.burokPricing || {});
    var PER_WORD = CFG.word, MIN = CFG.minStandard;
    function countWords(t) {
      t = $.trim(t);
      if (!t) return 0;
      // Chinese, Japanese and Korean have no spaces: count each character as a word
      var cjk = (t.match(/[぀-ヿ㐀-鿿가-힯]/g) || []).length;
      var rest = t.replace(/[぀-ヿ㐀-鿿가-힯]/g, ' ');
      var words = rest.split(/\s+/).filter(function (w) { return /[\p{L}\p{N}]/u.test(w); }).length;
      return words + cjk;
    }
    function eta(words) {
      if (words <= 1500) return '24 hours';
      if (words <= 5000) return '2 to 3 days';
      if (words <= 15000) return '4 to 6 days';
      return 'We\'ll quote a date';
    }
    function update() {
      var words = countWords($text.val());
      var raw = words * PER_WORD;
      var price = words ? Math.max(MIN, raw) : 0;
      $('#wcWords').text(words.toLocaleString());
      $('#wcChars').text($text.val().length.toLocaleString() + ' characters');
      $('#wcEta').text(words ? eta(words) : 'Paste text first');
      $('#wcPrice').text('$' + price.toFixed(2));
      $('#wcMin').text(words && raw < MIN ? 'Includes the $' + (MIN % 1 === 0 ? MIN : MIN.toFixed(2)) + ' minimum' : '');
      $('#wcOrder').attr('href', CFG.orderUrl + '?' + $.param({ service: 'standard', qty: Math.max(1, words) }));
    }
    var t;
    $text.on('input', function () { clearTimeout(t); t = setTimeout(update, 120); });
    $('#wcClear').on('click', function () { $text.val('').trigger('focus'); update(); });
    update();
  });
})(jQuery);
