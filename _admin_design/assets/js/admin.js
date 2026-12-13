/* =============================================================
   Burok Translation — Admin panel script
   Shared by every admin page. Requires jQuery 3.x + Bootstrap 5.
   -------------------------------------------------------------
   PART A runs on every admin page: sidebar, top bar, theme,
   command palette, toasts.
   PART B runs only where its elements exist (the dashboard):
   KPIs, charts, lists and the orders table.
   DEMO DATA: makeData() invents numbers so the dashboard can be
   seen working. Replace it with data from your Laravel API.
============================================================= */
(function ($) {
  'use strict';

  var html = document.documentElement;
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }
  var money = function (n, dec) { return '$' + Number(n).toLocaleString('en-US', { minimumFractionDigits: dec || 0, maximumFractionDigits: dec || 0 }); };
  var num = function (n) { return Number(n).toLocaleString('en-US'); };
  var esc = function (s) { return $('<span>').text(s).html(); };

  /* ---------- toasts ---------- */
  function toast(msg, icon) {
    var $t = $('<div class="toast ad-toast align-items-center" role="status" aria-live="polite" aria-atomic="true"><div class="d-flex"><div class="toast-body"><i class="fa-solid ' + (icon || 'fa-circle-check') + '"></i><span></span></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div></div>');
    $t.find('span').text(msg);
    $('#toastArea').append($t);
    var t = new bootstrap.Toast($t[0], { delay: 3200 });
    $t.on('hidden.bs.toast', function () { $t.remove(); });
    t.show();
  }
  window.adminToast = toast;

  $(function () {

    /* =============================================================
       PART A — every admin page
    ============================================================= */

    /* sidebar: collapse to an icon rail on desktop, slide-in drawer below 1200px */
    var isDesktop = function () { return window.innerWidth >= 1200; };
    $('#sidebarToggle').on('click', function () {
      if (isDesktop()) {
        html.classList.toggle('sidebar-collapsed');
        store('burokAdminSidebar', html.classList.contains('sidebar-collapsed') ? 'collapsed' : 'open');
        setTimeout(function () { if (window.drawAdminCharts) window.drawAdminCharts(); }, 260);               // charts follow the new width
      } else {
        document.body.classList.add('sidebar-open');
        $('#sidebar').find('a, button').first().trigger('focus');
      }
    });
    function closeDrawer() { document.body.classList.remove('sidebar-open'); }
    $('[data-sidebar-close]').on('click', closeDrawer);
    $(document).on('keydown', function (e) { if (e.key === 'Escape' && document.body.classList.contains('sidebar-open')) { closeDrawer(); $('#sidebarToggle').trigger('focus'); } });
    $('#sidebar').on('click', 'a[href]:not([data-bs-toggle])', function () { if (!isDesktop()) closeDrawer(); });
    $(window).on('resize', function () { if (isDesktop()) closeDrawer(); });

    /* theme */
    function paintThemeBtn() {
      var dark = html.getAttribute('data-theme') === 'dark';
      $('#themeToggle').attr('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode')
        .find('i').attr('class', dark ? 'fa-solid fa-sun' : 'fa-solid fa-moon');
      var tip = bootstrap.Tooltip.getInstance($('#themeToggle')[0]);
      if (tip) tip.setContent({ '.tooltip-inner': dark ? 'Light mode' : 'Dark mode' });
    }
    $('#themeToggle').on('click', function () {
      var dark = html.getAttribute('data-theme') !== 'dark';
      html.setAttribute('data-theme', dark ? 'dark' : 'light');
      store('burokAdminTheme', dark ? 'dark' : 'light');
      paintThemeBtn();
    });

    /* full screen */
    $('#fullscreenToggle').on('click', function () {
      if (!document.fullscreenElement) { if (html.requestFullscreen) html.requestFullscreen(); }
      else if (document.exitFullscreen) document.exitFullscreen();
    });
    $(document).on('fullscreenchange', function () {
      $('#fullscreenToggle i').attr('class', document.fullscreenElement ? 'fa-solid fa-compress' : 'fa-solid fa-expand');
    });

    /* tooltips */
    $('[data-bs-toggle="tooltip"]').each(function () { new bootstrap.Tooltip(this, { trigger: 'hover' }); });
    paintThemeBtn();

    /* notifications */
    $('#markAllRead').on('click', function () {
      $('#notifList li').removeClass('unread');
      $('#notifDot').remove();
      $(this).closest('.dropdown').find('[data-bs-toggle="dropdown"]').attr('aria-label', 'Notifications');
    });

    /* command palette: every sidebar link + quick actions, Ctrl/Cmd + K */
    if (/Mac|iPhone|iPad/.test(navigator.platform)) $('.kbd-mod').text('⌘');
    var cmdItems = [];
    $('#sidebarNav .sb-label').each(function () {
      var group = $(this).text();
      $(this).next('.sb-menu').find('a[href]').each(function () {
        var $a = $(this);
        if ($a.is('[data-bs-toggle]')) return;
        var label = $a.clone().children('.sb-pill, .sb-badge').remove().end().text().trim();
        var $parent = $a.closest('.sb-sub').prev('.sb-link');
        var icon = ($a.find('i').first().attr('class') || ($parent.find('i').first().attr('class')) || 'fa-solid fa-circle');
        cmdItems.push({ group: group, label: ($parent.length ? $parent.find('span').first().text() + ': ' : '') + label, href: $a.attr('href'), icon: icon });
      });
    });
    $('.tb-create').next('.dropdown-menu').find('.dropdown-item').each(function () {
      cmdItems.push({ group: 'Quick actions', label: $(this).text().trim(), href: $(this).attr('href'), icon: $(this).find('i').attr('class') });
    });
    var cmdActive = 0;
    function renderCmd(q) {
      q = (q || '').toLowerCase().trim();
      var list = cmdItems.filter(function (i) { return !q || i.label.toLowerCase().indexOf(q) > -1 || i.group.toLowerCase().indexOf(q) > -1; });
      var out = [], lastGroup = '';
      list.forEach(function (i, n) {
        if (i.group !== lastGroup) { out.push('<li class="cmd-group" role="presentation">' + esc(i.group) + '</li>'); lastGroup = i.group; }
        out.push('<li class="cmd-item" role="option" data-n="' + n + '"><a href="' + esc(i.href) + '"><i class="' + esc(i.icon) + '"></i><span>' + esc(i.label) + '</span><small>' + esc(i.group) + '</small></a></li>');
      });
      $('#cmdList').html(out.length ? out.join('') : '<li class="cmd-empty">No pages match "' + esc(q) + '".</li>');
      cmdActive = 0; markCmd();
    }
    function markCmd() {
      var $it = $('#cmdList .cmd-item').removeClass('is-active').attr('aria-selected', 'false');
      var $a = $it.eq(cmdActive).addClass('is-active').attr('aria-selected', 'true');
      if ($a.length) $a[0].scrollIntoView({ block: 'nearest' });
    }
    $('#cmdPalette').on('shown.bs.modal', function () { $('#cmdInput').val('').trigger('focus'); renderCmd(''); });
    $('#cmdInput').on('input', function () { renderCmd(this.value); }).on('keydown', function (e) {
      var n = $('#cmdList .cmd-item').length;
      if (e.key === 'ArrowDown') { e.preventDefault(); cmdActive = (cmdActive + 1) % Math.max(n, 1); markCmd(); }
      if (e.key === 'ArrowUp') { e.preventDefault(); cmdActive = (cmdActive - 1 + n) % Math.max(n, 1); markCmd(); }
      if (e.key === 'Enter') { e.preventDefault(); var $a = $('#cmdList .cmd-item.is-active a'); if ($a.length) $a[0].click(); }
    });
    $('#cmdList').on('mousemove', '.cmd-item', function () { cmdActive = $('#cmdList .cmd-item').index(this); markCmd(); })
      .on('click', 'a', function () { bootstrap.Modal.getOrCreateInstance(document.getElementById('cmdPalette')).hide(); });
    $(document).on('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); bootstrap.Modal.getOrCreateInstance(document.getElementById('cmdPalette')).show(); }
    });

    $('#year').text(new Date().getFullYear());

    /* =============================================================
       PART B — dashboard only
    ============================================================= */
    if (!$('#kpis').length) return;

    /* greeting */
    var h = new Date().getHours();
    $('#greeting').text(h < 12 ? 'Good morning' : (h < 18 ? 'Good afternoon' : 'Good evening'));
    $('.ad-alert-close').on('click', function () { $(this).closest('.ad-alert').slideUp(180); });

    /* ---------- demo data (replace with your API) ---------- */
    function rng(seed) { return function () { seed = (seed * 9301 + 49297) % 233280; return seed / 233280; }; }
    var RANGES = {
      today: { n: 24, label: function (i) { return (i < 10 ? '0' : '') + i + ':00'; }, unit: 'hour', note: 'Today', sub: 'Hourly', base: 95, ord: 4, factor: 1 / 30, prevGrowth: 0.06 },
      '7d': { n: 7, label: function (i) { var d = new Date(); d.setDate(d.getDate() - (6 - i)); return d.toLocaleDateString('en-US', { weekday: 'short', day: 'numeric' }); }, unit: 'day', note: 'Last 7 days', sub: 'Daily', base: 2300, ord: 62, factor: 7 / 30, prevGrowth: 0.09 },
      '30d': { n: 30, label: function (i) { var d = new Date(); d.setDate(d.getDate() - (29 - i)); return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }); }, unit: 'day', note: 'Last 30 days', sub: 'Daily', base: 2250, ord: 60, factor: 1, prevGrowth: 0.12 },
      '12m': { n: 12, label: function (i) { var d = new Date(); d.setMonth(d.getMonth() - (11 - i)); return d.toLocaleDateString('en-US', { month: 'short' }); }, unit: 'month', note: 'Last 12 months', sub: 'Monthly', base: 52000, ord: 1400, factor: 12, prevGrowth: 0.31 }
    };
    function makeData(key) {
      var R = RANGES[key], r = rng(key.length * 7919 + 17), rev = [], ord = [];
      for (var i = 0; i < R.n; i++) {
        var trend = 0.82 + 0.36 * (i / Math.max(R.n - 1, 1));
        var wave = key === 'today' ? Math.max(0.15, Math.sin((i - 6) / 24 * Math.PI * 2) * 0.6 + 0.7) : (key === '12m' ? 1 : (new Date(Date.now() - (R.n - 1 - i) * 864e5).getDay() % 6 === 0 ? 0.72 : 1));
        var o = Math.max(1, Math.round(R.ord * trend * wave * (0.85 + r() * 0.3)));
        ord.push(o);
        rev.push(Math.round(o * (34 + r() * 10)));
      }
      var sum = function (a) { return a.reduce(function (s, v) { return s + v; }, 0); };
      var revenue = sum(rev), orders = sum(ord);
      var prevRev = revenue / (1 + R.prevGrowth), prevOrd = orders / (1 + R.prevGrowth * 0.8);
      return {
        R: R, labels: Array.from({ length: R.n }, function (_, i) { return R.label(i); }), rev: rev, ord: ord,
        kpi: {
          revenue: { v: money(revenue), d: (revenue / prevRev - 1) * 100, spark: rev },
          orders: { v: num(orders), d: (orders / prevOrd - 1) * 100, spark: ord },
          pages: { v: num(Math.round(orders * 2.2)), d: (orders / prevOrd - 1) * 100 + 1.4, spark: ord.map(function (x) { return x * 2.2; }) },
          ontime: { v: (key === 'today' ? 98.9 : 97.6) + '%', d: key === 'today' ? 0.4 : 1.1, spark: ord.map(function (_, i) { return 95 + Math.sin(i) * 1.2 + i / R.n * 2; }), pts: true }
        },
        mini: { turnaround: (key === 'today' ? 16.2 : 18.4) + ' h', linguists: num(key === 'today' ? 148 : 212), rating: '4.9', tickets: '6', customers: num(Math.round(orders * 0.42)) },
        mix: [
          { name: 'Certified translation', color: 'var(--series-1)', v: revenue * 0.68 },
          { name: 'Standard translation', color: 'var(--series-2)', v: revenue * 0.24 },
          { name: 'Business accounts', color: 'var(--series-3)', v: revenue * 0.08 }
        ],
        addons: [['Rush delivery', Math.round(orders * 0.21)], ['Notarization', Math.round(orders * 0.14)], ['Printed copies', Math.round(orders * 0.09)], ['Apostille', Math.round(orders * 0.03)]],
        pairs: [['Spanish to English', 0.24], ['Arabic to English', 0.14], ['Chinese to English', 0.11], ['Bengali to English', 0.10], ['Portuguese to English', 0.07], ['Ukrainian to English', 0.06]].map(function (p) { return [p[0], Math.max(1, Math.round(orders * p[1]))]; })
      };
    }

    var state = { range: '30d', measure: 'revenue', data: null };

    /* ---------- KPI cards ---------- */
    function deltaHtml(d, suffix) {
      var up = d >= 0;
      return '<i class="fa-solid fa-arrow-' + (up ? 'up' : 'down') + '"></i>' + (up ? '+' : '−') + Math.abs(d).toFixed(1) + (suffix || '%') + '<small>vs previous</small>';
    }
    function sparkline(svg, values) {
      var w = 96, hgt = 32, min = Math.min.apply(null, values), max = Math.max.apply(null, values), span = max - min || 1;
      var pts = values.map(function (v, i) { return [i / (values.length - 1) * w, hgt - 3 - (v - min) / span * (hgt - 6)]; });
      var d = pts.map(function (p, i) { return (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1); }).join(' ');
      svg.setAttribute('viewBox', '0 0 ' + w + ' ' + hgt);
      svg.setAttribute('preserveAspectRatio', 'none');
      svg.innerHTML = '<path class="area" d="' + d + ' L' + w + ' ' + hgt + ' L0 ' + hgt + ' Z"></path><path class="line" d="' + d + '" vector-effect="non-scaling-stroke"></path>';
    }
    function renderKpis() {
      var D = state.data;
      $('.kpi').each(function () {
        var k = D.kpi[$(this).data('kpi')];
        $(this).find('[data-value]').text(k.v);
        $(this).find('[data-delta]').attr('class', 'delta ' + (k.d >= 0 ? 'up' : 'down')).html(deltaHtml(k.d, k.pts ? ' pts' : '%'));
        sparkline($(this).find('[data-spark]')[0], k.spark);
      });
      $.each(D.mini, function (k, v) { $('[data-mini="' + k + '"]').text(v); });
      $('#rangeNote').text(D.R.note);
    }

    /* ---------- main chart (one measure at a time, one axis) ---------- */
    var NS = 'http://www.w3.org/2000/svg';
    function niceMax(v) { var p = Math.pow(10, Math.floor(Math.log10(v))); var n = v / p; return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 2.5 ? 2.5 : n <= 5 ? 5 : 10) * p; }
    function fmtAxis(v, isMoney) { var s = v >= 1000 ? (v / 1000).toFixed(v % 1000 ? 1 : 0) + 'k' : String(Math.round(v)); return isMoney ? '$' + s : s; }

    function drawTrend() {
      var D = state.data, el = document.getElementById('trendChart');
      if (!el) return;
      var isRev = state.measure === 'revenue', vals = isRev ? D.rev : D.ord, labels = D.labels;
      var W = el.clientWidth, H = el.clientHeight;
      var pad = { l: 48, r: 12, t: 12, b: 28 };
      var iw = W - pad.l - pad.r, ih = H - pad.t - pad.b, n = vals.length;
      var max = niceMax(Math.max.apply(null, vals) * 1.1);
      var y = function (v) { return pad.t + ih - v / max * ih; };
      var useBars = !isRev;
      var step = useBars ? iw / n : iw / (n - 1);
      var x = function (i) { return pad.l + (useBars ? step * i + step / 2 : step * i); };

      var s = '<svg viewBox="0 0 ' + W + ' ' + H + '" aria-hidden="true">';
      s += '<defs><linearGradient id="areaGrad" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" style="stop-color:var(--chart-line);stop-opacity:.22"/><stop offset="100%" style="stop-color:var(--chart-line);stop-opacity:0"/></linearGradient></defs>';
      s += '<g class="grid">';
      for (var g = 0; g <= 4; g++) { var gy = pad.t + ih - ih * g / 4; s += '<line x1="' + pad.l + '" x2="' + (W - pad.r) + '" y1="' + gy + '" y2="' + gy + '"></line>'; }
      s += '</g><g class="axis">';
      for (g = 0; g <= 4; g++) { s += '<text x="' + (pad.l - 10) + '" y="' + (pad.t + ih - ih * g / 4 + 4) + '" text-anchor="end">' + fmtAxis(max * g / 4, isRev) + '</text>'; }
      var every = Math.ceil(n / Math.max(2, Math.floor(iw / 70)));
      for (var i = 0; i < n; i++) {
        if (i % every !== 0 && i !== n - 1) continue;
        if (i === n - 1 && i % every !== 0 && (n - 1) % every < every * 0.6) continue;
        s += '<text x="' + x(i) + '" y="' + (H - 8) + '" text-anchor="middle">' + esc(labels[i]) + '</text>';
      }
      s += '</g>';
      if (useBars) {
        var bw = Math.max(3, Math.min(28, step - 2));
        vals.forEach(function (v, i) {
          var bx = x(i) - bw / 2, by = y(v), bh = pad.t + ih - by, r = Math.min(4, bw / 2, bh);
          s += '<path class="c-bar" data-i="' + i + '" d="M' + bx + ' ' + (pad.t + ih) + ' V' + (by + r) + ' Q' + bx + ' ' + by + ' ' + (bx + r) + ' ' + by + ' H' + (bx + bw - r) + ' Q' + (bx + bw) + ' ' + by + ' ' + (bx + bw) + ' ' + (by + r) + ' V' + (pad.t + ih) + ' Z"></path>';
        });
      } else {
        var line = vals.map(function (v, i) { return (i ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(v).toFixed(1); }).join(' ');
        s += '<path class="c-area" d="' + line + ' L' + x(n - 1) + ' ' + (pad.t + ih) + ' L' + x(0) + ' ' + (pad.t + ih) + ' Z"></path>';
        s += '<path class="c-line" d="' + line + '"></path>';
        s += '<line class="c-cross" y1="' + pad.t + '" y2="' + (pad.t + ih) + '" x1="-10" x2="-10"></line><circle class="c-dot" r="5" cx="-10" cy="-10"></circle>';
      }
      s += '<rect class="hit" x="' + pad.l + '" y="' + pad.t + '" width="' + iw + '" height="' + ih + '" fill="transparent"></rect></svg>';
      el.innerHTML = s + '<div class="chart-tip"><span></span><strong></strong></div>';

      var $tip = $(el).find('.chart-tip');
      function show(clientX) {
        var rect = el.getBoundingClientRect(), px = clientX - rect.left;
        var i = useBars ? Math.floor((px - pad.l) / step) : Math.round((px - pad.l) / step);
        i = Math.max(0, Math.min(n - 1, i));
        var cx = x(i), cy = y(vals[i]);
        if (useBars) { $(el).find('.c-bar').removeClass('is-hover').filter('[data-i="' + i + '"]').addClass('is-hover'); }
        else { $(el).find('.c-cross').attr({ x1: cx, x2: cx }); $(el).find('.c-dot').attr({ cx: cx, cy: cy }); }
        $tip.find('span').text(labels[i]);
        $tip.find('strong').text(isRev ? money(vals[i]) : num(vals[i]) + (vals[i] === 1 ? ' order' : ' orders'));
        var tx = Math.min(Math.max(cx, 70), W - 70);
        $tip.css({ left: tx, top: cy }).addClass('show'); $(el).addClass('is-hover');
      }
      function hide() {
        $tip.removeClass('show'); $(el).removeClass('is-hover');
        $(el).find('.c-bar').removeClass('is-hover');
        $(el).find('.c-cross').attr({ x1: -10, x2: -10 }); $(el).find('.c-dot').attr({ cx: -10, cy: -10 });
      }
      $(el).find('.hit').on('pointermove pointerdown', function (e) { show(e.originalEvent.clientX); }).on('pointerleave', hide);

      var total = vals.reduce(function (a, b) { return a + b; }, 0);
      $('#trendTitle').text(isRev ? 'Revenue over time' : 'Orders over time');
      $('#trendSub').text(D.R.sub + ' ' + (isRev ? 'revenue' : 'orders') + ', ' + D.R.note.toLowerCase());
      $('#trendTotal').text(isRev ? money(total) : num(total) + ' orders');
      var k = D.kpi[isRev ? 'revenue' : 'orders'];
      $('#trendDelta').attr('class', 'delta ' + (k.d >= 0 ? 'up' : 'down')).html(deltaHtml(k.d));
      el.setAttribute('aria-label', (isRev ? 'Revenue' : 'Orders') + ' ' + D.R.note.toLowerCase() + ', total ' + (isRev ? money(total) : num(total)));
      $('#trendTable').html('<thead><tr><th scope="col">' + (D.R.unit === 'hour' ? 'Hour' : D.R.unit === 'month' ? 'Month' : 'Day') + '</th><th scope="col" class="text-end">' + (isRev ? 'Revenue' : 'Orders') + '</th></tr></thead><tbody>' +
        vals.map(function (v, i) { return '<tr><td>' + esc(labels[i]) + '</td><td class="text-end">' + (isRev ? money(v) : num(v)) + '</td></tr>'; }).join('') + '</tbody>');
    }

    /* ---------- service mix, add-ons, pairs ---------- */
    function renderMix() {
      var D = state.data, total = D.mix.reduce(function (s, m) { return s + m.v; }, 0);
      $('#mixBar').html(D.mix.map(function (m) { var p = m.v / total * 100; return '<span style="width:' + p + '%;background:' + m.color + '" title="' + esc(m.name) + ': ' + money(m.v) + ' (' + p.toFixed(0) + '%)"></span>'; }).join(''));
      $('#mixLegend').html(D.mix.map(function (m) { return '<li><span class="sw" style="background:' + m.color + '"></span><span class="nm">' + esc(m.name) + '</span><span class="vl">' + money(m.v) + '</span><span class="pc">' + (m.v / total * 100).toFixed(0) + '%</span></li>'; }).join(''));
      $('#addonList').html(D.addons.map(function (a) { return '<li><span>' + a[0] + '</span><strong>' + num(a[1]) + '</strong></li>'; }).join(''));
      $('#mixSub').text(D.R.note);
      $('#pairsSub').text('By orders, ' + D.R.note.toLowerCase());
      var maxP = D.pairs[0][1];
      $('#pairs').html(D.pairs.map(function (p) { return '<li><span class="hb-name">' + p[0] + '</span><span class="hb-val">' + num(p[1]) + '</span><div class="hb-track"><span data-w="' + (p[1] / maxP * 100) + '"></span></div></li>'; }).join(''));
      growBars('#pairs');
    }
    function growBars(sel) { requestAnimationFrame(function () { $(sel).find('.hb-track span').each(function () { this.style.width = $(this).data('w') + '%'; }); }); }

    /* ---------- pipeline (live, not tied to the date range) ---------- */
    var PIPE = [['Unassigned', 'fa-user-slash', 9], ['Files checked', 'fa-list-check', 14], ['Translating', 'fa-language', 38], ['In review', 'fa-user-check', 21], ['Delivered today', 'fa-file-circle-check', 47], ['Shipping', 'fa-truck-fast', 6]];
    var pmax = Math.max.apply(null, PIPE.map(function (p) { return p[2]; }));
    $('#pipeline').html(PIPE.map(function (p) { return '<li><span class="hb-name"><i class="fa-solid ' + p[1] + '"></i>' + p[0] + '</span><span class="hb-val">' + p[2] + '</span><div class="hb-track"><span data-w="' + (p[2] / pmax * 100) + '"></span></div></li>'; }).join(''));
    growBars('#pipeline');

    /* ---------- deadline countdowns ---------- */
    var t0 = Date.now();
    function tick() {
      $('#riskList li').each(function () {
        var left = Math.max(0, $(this).data('due') * 60000 - (Date.now() - t0));
        var hh = Math.floor(left / 3600000), mm = Math.floor(left % 3600000 / 60000);
        $(this).find('[data-countdown]').text(left ? hh + 'h ' + mm + 'm' : 'Due now');
      });
    }
    tick(); setInterval(tick, 30000);

    /* ---------- linguists ---------- */
    var LING = [
      ['Elena Márquez', 'Spanish, Portuguese', 'photo-1534528741775-53994a69daeb', 34, 40, true],
      ['Imran Khan', 'Bengali, Hindi, Urdu', 'photo-1500648767791-00dcc994a43e', 40, 40, true],
      ['Leila Ahmadi', 'Arabic, Farsi', 'photo-1544005313-94ddf0286df2', 22, 35, true],
      ['Wei Chen', 'Chinese, Japanese', 'photo-1507003211169-0a1dd7228f2d', 18, 40, false],
      ['Olena Petrenko', 'Ukrainian, Russian', 'photo-1438761681033-6461ffad8d80', 28, 30, true]
    ];
    $('#lingList').html(LING.map(function (l) {
      var full = l[3] >= l[4], p = Math.min(100, l[3] / l[4] * 100);
      return '<li class="ling"><span class="ling-av"><img src="https://images.unsplash.com/' + l[2] + '?w=80&h=80&fit=crop" alt="' + esc(l[0]) + '" width="40" height="40"><span class="presence' + (l[5] ? ' on' : '') + '" title="' + (l[5] ? 'Online' : 'Offline') + '"></span></span>' +
        '<span class="ling-name">' + esc(l[0]) + '<small>' + esc(l[1]) + '</small></span>' +
        '<span class="ling-load' + (full ? ' full' : '') + '">' + l[3] + ' / ' + l[4] + (full ? ' <i class="fa-solid fa-circle-exclamation" title="At capacity"></i>' : '') + '</span>' +
        '<span class="ling-track"><span class="' + (full ? 'full' : '') + '" style="width:' + p + '%"></span></span></li>';
    }).join(''));

    /* ---------- orders table ---------- */
    var STATUS = {
      new: ['s-new', 'fa-user-slash', 'Unassigned'], progress: ['s-progress', 'fa-language', 'Translating'],
      review: ['s-review', 'fa-user-check', 'In review'], delivered: ['s-done', 'fa-circle-check', 'Delivered'], late: ['s-late', 'fa-triangle-exclamation', 'Overdue']
    };
    var ORDERS = [
      ['BT-482921', 'Maria Torres', 'maria@example.com', 'Spanish', 'English', 'Certified', 66, 'new', '23h 40m'],
      ['BT-482913', 'Amira Nasser', 'amira@example.com', 'Arabic', 'English', 'Certified', 22, 'review', '1h 35m'],
      ['BT-482877', 'Daniel Kruger', 'dk@meridianlaw.com', 'Spanish', 'English', 'Certified', 99, 'progress', '2h 10m'],
      ['BT-482860', 'Arif Hossain', 'arif@example.com', 'Bengali', 'English', 'Certified', 44, 'review', '2h 50m'],
      ['BT-482841', 'Reza Karimi', 'reza@example.com', 'Farsi', 'English', 'Certified', 22, 'new', '4h 10m'],
      ['BT-482833', 'Sofia Rossi', 'sofia@example.com', 'English', 'Italian', 'Standard', 38.4, 'progress', '9h 05m'],
      ['BT-482819', 'Olha Bondar', 'olha@example.com', 'Ukrainian', 'English', 'Certified', 44, 'progress', '5h 30m'],
      ['BT-482790', 'Sofia Ramírez', 'sofia.r@example.com', 'Spanish', 'English', 'Certified', 22, 'delivered', 'Delivered'],
      ['BT-482771', 'Kenji Tanaka', 'kenji@example.com', 'Japanese', 'English', 'Certified', 85.95, 'delivered', 'Delivered'],
      ['BT-482702', 'Lucas Martins', 'lucas@example.com', 'Portuguese', 'English', 'Standard', 25, 'late', '1h late'],
      ['BT-482688', 'Wei Zhang', 'wei@example.com', 'Chinese (Simplified)', 'English', 'Certified', 66, 'delivered', 'Delivered'],
      ['BT-482650', 'Grace Okafor', 'grace@example.com', 'French', 'English', 'Certified', 132, 'delivered', 'Delivered']
    ];
    var tbl = { filter: 'all', q: '' };
    var inFilter = function (o) { return tbl.filter === 'all' || (tbl.filter === 'progress' ? (o[7] === 'progress' || o[7] === 'review' || o[7] === 'late') : o[7] === tbl.filter); };
    function renderOrders() {
      var q = tbl.q.toLowerCase();
      var rows = ORDERS.filter(function (o) { return inFilter(o) && (!q || o.join(' ').toLowerCase().indexOf(q) > -1); });
      $('#ordersTable tbody').html(rows.map(function (o) {
        var st = STATUS[o[7]], init = o[1].split(' ').map(function (w) { return w[0]; }).join('');
        return '<tr data-id="' + o[0] + '">' +
          '<td class="col-check"><input type="checkbox" class="form-check-input row-check" aria-label="Select ' + o[0] + '"></td>' +
          '<td data-label="Order"><span class="o-id">' + o[0] + '<small>' + o[5] + ' translation</small></span></td>' +
          '<td data-label="Customer"><span class="o-cust"><span class="o-av" aria-hidden="true">' + esc(init) + '</span><span><strong>' + esc(o[1]) + '</strong><small>' + esc(o[2]) + '</small></span></span></td>' +
          '<td data-label="Languages"><span class="o-lang">' + esc(o[3]) + '<i class="fa-solid fa-arrow-right" aria-label="to"></i>' + esc(o[4]) + '</span></td>' +
          '<td class="num" data-label="Amount">' + money(o[6], 2) + '</td>' +
          '<td data-label="Status"><span class="status ' + st[0] + '"><i class="fa-solid ' + st[1] + '"></i>' + st[2] + '</span></td>' +
          '<td data-label="Due"><span class="o-due' + (o[7] === 'late' ? ' late' : '') + '"><i class="fa-regular fa-clock"></i>' + o[8] + '</span></td>' +
          '<td class="col-act"><div class="dropdown"><button type="button" class="row-menu" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for ' + o[0] + '"><i class="fa-solid fa-ellipsis"></i></button>' +
          '<ul class="dropdown-menu dropdown-menu-end ad-menu"><li><a class="dropdown-item" href="#"><i class="fa-regular fa-eye"></i>View order</a></li><li><button type="button" class="dropdown-item" data-act="assign"><i class="fa-solid fa-user-plus"></i>Assign linguist</button></li><li><a class="dropdown-item" href="mailto:' + esc(o[2]) + '"><i class="fa-regular fa-envelope"></i>Email customer</a></li><li><hr class="dropdown-divider"></li><li><button type="button" class="dropdown-item text-danger-soft" data-act="refund"><i class="fa-solid fa-rotate-left"></i>Issue refund</button></li></ul></div></td></tr>';
      }).join(''));
      $('#ordersEmpty').prop('hidden', rows.length > 0);
      $('#ordersCount').text('Showing ' + rows.length + ' of 128 orders');
      $('#ordersSub').text(rows.length + ' shown, newest first');
      $('.tab-line').each(function () {
        var f = $(this).data('filter'), keep = tbl.filter; tbl.filter = f;
        $(this).find('span').text(ORDERS.filter(inFilter).length); tbl.filter = keep;
      });
      $('#checkAll').prop('checked', false).prop('indeterminate', false);
      syncBulk();
    }
    function syncBulk() {
      var $c = $('#ordersTable .row-check'), n = $c.filter(':checked').length;
      $('#bulkBar').prop('hidden', n === 0); $('#bulkCount').text(n);
      $('#checkAll').prop('checked', n > 0 && n === $c.length).prop('indeterminate', n > 0 && n < $c.length);
      $c.each(function () { $(this).closest('tr').toggleClass('is-selected', this.checked); });
    }
    $('.tab-line').on('click', function () { $('.tab-line').removeClass('active').attr('aria-selected', 'false'); $(this).addClass('active').attr('aria-selected', 'true'); tbl.filter = $(this).data('filter'); renderOrders(); });
    var st;
    $('#orderSearch').on('input', function () { var v = this.value; clearTimeout(st); st = setTimeout(function () { tbl.q = $.trim(v); renderOrders(); }, 150); });
    $('#checkAll').on('change', function () { $('#ordersTable .row-check').prop('checked', this.checked); syncBulk(); });
    $('#ordersTable').on('change', '.row-check', syncBulk)
      .on('click', '[data-act="assign"]', function () { toast($(this).closest('tr').data('id') + ': choose a linguist on the order page.', 'fa-user-plus'); })
      .on('click', '[data-act="refund"]', function () { toast('Refund started for ' + $(this).closest('tr').data('id') + '.', 'fa-rotate-left'); });

    function csv(rows) {
      var head = ['Order', 'Customer', 'Email', 'From', 'To', 'Service', 'Amount', 'Status', 'Due'];
      var body = rows.map(function (o) { return [o[0], o[1], o[2], o[3], o[4], o[5], o[6].toFixed(2), STATUS[o[7]][2], o[8]].map(function (c) { return '"' + String(c).replace(/"/g, '""') + '"'; }).join(','); });
      var blob = new Blob([head.join(',') + '\n' + body.join('\n')], { type: 'text/csv;charset=utf-8' });
      var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'burok-orders-' + new Date().toISOString().slice(0, 10) + '.csv';
      document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
    }
    $('[data-bulk]').on('click', function () {
      var ids = $('#ordersTable .row-check:checked').closest('tr').map(function () { return $(this).data('id'); }).get();
      var act = $(this).data('bulk');
      if (act === 'clear') { $('#ordersTable .row-check').prop('checked', false); syncBulk(); return; }
      if (act === 'export') { csv(ORDERS.filter(function (o) { return ids.indexOf(o[0]) > -1; })); toast(ids.length + (ids.length === 1 ? ' order' : ' orders') + ' exported.', 'fa-download'); return; }
      toast(ids.length + (ids.length === 1 ? ' order is' : ' orders are') + ' ready to assign.', 'fa-user-plus');
    });
    $('#exportCsv').on('click', function () { csv(ORDERS); toast('Orders exported as CSV.', 'fa-download'); });

    /* ---------- range + measure ---------- */
    function load(range) {
      state.range = range; state.data = makeData(range);
      renderKpis(); renderMix(); drawTrend();
    }
    var drawCharts = function () { if (state.data) drawTrend(); };
    window.drawAdminCharts = drawCharts;
    $('[data-range]').on('click', function () {
      $('[data-range]').removeClass('active').attr('aria-pressed', 'false');
      $(this).addClass('active').attr('aria-pressed', 'true');
      load($(this).data('range'));
    });
    $('[data-measure]').on('click', function () {
      $('[data-measure]').removeClass('active').attr('aria-pressed', 'false');
      $(this).addClass('active').attr('aria-pressed', 'true');
      state.measure = $(this).data('measure'); drawTrend();
    });
    var rt; $(window).on('resize', function () { clearTimeout(rt); rt = setTimeout(drawCharts, 120); });

    load('30d');
    renderOrders();
  });
})(jQuery);
