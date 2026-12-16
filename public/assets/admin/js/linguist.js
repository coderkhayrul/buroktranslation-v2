/* =========================================================
   Linguist portal: live deadline countdowns.
   <span data-due="2026-12-20T15:00:00Z">fallback text</span>
========================================================== */
(function ($) {
  'use strict';

  function label(ms) {
    if (ms <= 0) {
      var late = Math.abs(ms), h = Math.floor(late / 3600000);
      return { text: h >= 24 ? Math.floor(h / 24) + 'd overdue' : (h > 0 ? h + 'h overdue' : 'Overdue'), cls: 'text-danger' };
    }
    var mins = Math.floor(ms / 60000), d = Math.floor(mins / 1440), hr = Math.floor((mins % 1440) / 60), m = mins % 60;
    var text = d > 0 ? d + 'd ' + hr + 'h left' : (hr > 0 ? hr + 'h ' + m + 'm left' : m + 'm left');
    return { text: text, cls: ms < 86400000 ? 'text-warning-emphasis' : '' };
  }

  function tick() {
    var now = Date.now();
    $('[data-due]').each(function () {
      var due = Date.parse(this.getAttribute('data-due'));
      if (isNaN(due)) return;
      var l = label(due - now);
      $(this).text(l.text).removeClass('text-danger text-warning-emphasis').addClass(l.cls);
    });
  }

  $(function () {
    if (!$('[data-due]').length) return;
    tick();
    setInterval(tick, 30000);
  });
})(jQuery);
