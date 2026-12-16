/* =============================================================
   Burok Translation — Pricing page estimator (pricing.html)
   Prices come from Settings -> Pricing (window.burokPricing); the numbers below are only a fallback.
============================================================= */
(function ($) {
  'use strict';

  $(function () {
    var $range = $('#estRange');
    if (!$range.length) return;

    var PRICE = $.extend({ page: 22, word: 0.08, minStandard: 25, rush: 0.5, notary: 19.95, apostille: 89, orderUrl: 'order.html' }, window.burokPricing || {});
    function rate(n) { return '$' + (n % 1 === 0 ? String(n) : String(+n.toFixed(4)).replace(/^(\d+\.\d)$/, '$10')); }
    var RANGE = {
      certified: { min: 1, max: 30, step: 1, value: 3, label: 'Number of pages' },
      standard: { min: 100, max: 10000, step: 100, value: 1000, label: 'Number of words' }
    };

    function service() { return $('input[name="estService"]:checked').val(); }
    function money(n) { return '$' + n.toFixed(2); }

    function paintTrack() {
      var pct = ($range.val() - $range.attr('min')) / ($range.attr('max') - $range.attr('min')) * 100;
      $range.css('--fill', pct + '%');
    }

    function update() {
      var svc = service(), qty = parseInt($range.val(), 10);
      var rush = $('input[name="estSpeed"]:checked').val() === 'rush';
      var base, breakdown;

      if (svc === 'certified') {
        base = qty * PRICE.page;
        breakdown = qty + (qty === 1 ? ' page' : ' pages') + ' × ' + rate(PRICE.page);
        $('#estValue').text(qty + (qty === 1 ? ' page' : ' pages'));
      } else {
        base = Math.max(PRICE.minStandard, qty * PRICE.word);
        breakdown = qty.toLocaleString() + ' words × ' + rate(PRICE.word) + (qty * PRICE.word < PRICE.minStandard ? ' (' + rate(PRICE.minStandard) + ' minimum)' : '');
        $('#estValue').text(qty.toLocaleString() + ' words');
      }

      var total = base * (rush ? 1 + PRICE.rush : 1);
      if (rush) breakdown += ', rush';
      if ($('#estApostille').is(':checked')) { total += PRICE.apostille; breakdown += ', apostille'; }
      else if ($('#estNotary').is(':checked')) { total += PRICE.notary; breakdown += ', notarized'; }

      // same delivery rule as the order page
      var extra = svc === 'certified' ? Math.ceil(Math.max(0, qty - 3) / 5) : Math.ceil(Math.max(0, qty - 1500) / 2000);
      var hours = (rush ? 12 : 24) * (1 + extra);
      $('#estEta').text(hours <= 48 ? 'Ready in about ' + hours + ' hours' : 'Ready in about ' + Math.round(hours / 24) + ' days');

      $('#estTotal, #estMini').text(money(total));
      $('#estBreakdown').text(breakdown);
      $('#estOrder').attr('href', PRICE.orderUrl + '?' + $.param({
        service: svc, qty: qty, speed: rush ? 'rush' : 'standard',
        notary: $('#estNotary').is(':checked') ? 1 : 0,
        apostille: $('#estApostille').is(':checked') ? 1 : 0
      }));
      paintTrack();
    }

    // apostille includes notarization
    $('#estApostille').on('change', function () {
      $('#estNotary').prop('disabled', this.checked);
      if (this.checked) $('#estNotary').prop('checked', false);
    });

    $('input[name="estService"]').on('change', function () {
      var r = RANGE[service()];
      $range.attr({ min: r.min, max: r.max, step: r.step }).val(r.value);
      $('#estRangeLabel').text(r.label);
      $('#estMin').text(r.min.toLocaleString());
      $('#estMax').text(r.max.toLocaleString());
      update();
    });

    $range.on('input change', update);
    $('input[name="estSpeed"], #estNotary, #estApostille').on('change', update);
    update();
  });
})(jQuery);
