/* =============================================================
   Burok Translation — Admin panel script
   Shared by every admin page. Requires jQuery 3.x + Bootstrap 5.
   -------------------------------------------------------------
   PART A runs on every admin page: sidebar, top bar, theme,
   command palette, toasts.
   PART B runs only where its elements exist (the dashboard):
   KPIs, charts, lists and the orders table.
   DATA: the range widgets come from DashboardAnalyticsService
   (#dashData on first paint, then GET data-data-url?range=...);
   the orders table pages through GET data-orders-url.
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
    /* dropdowns opened or closed by hand: keep the parent item's "open" class in step (the server sets it for the current page) */
    $('#sidebar').on('show.bs.collapse hide.bs.collapse', '.sb-sub', function (e) {
      if (e.target !== this) return;
      $(this).closest('li').toggleClass('open', e.type === 'show');
    });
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

    /* notifications: the signed-in admin's own feed (partials/admin/topbar, NotificationController) */
    var $notifList = $('#notifList');
    if ($notifList.length && $notifList.data('feed-url')) {
      var $notifToggle = $('#notifToggle'), $markAll = $('#markAllRead');

      var notifCount = function (n) {
        var $dot = $('#notifDot');
        if (n > 0) {
          if (!$dot.length) $dot = $('<span class="tb-dot" id="notifDot"></span>').appendTo($notifToggle);
          $dot.text(n > 99 ? '99+' : n);
        } else {
          $dot.remove();
        }
        $markAll.prop('hidden', n === 0);
        $notifToggle.attr('aria-label', n > 0 ? 'Notifications, ' + n + ' unread' : 'Notifications');
      };

      var notifRender = function (items) {
        if (!items.length) {
          $notifList.html('<li class="notif-empty"><span class="notif-icon"><i class="fa-regular fa-bell"></i></span><div><p>No new notifications</p><small>New orders, messages and reviews show up here.</small></div></li>');
          return;
        }
        $notifList.html(items.map(function (n) {
          return '<li class="' + (n.unread ? 'unread' : '') + '" data-notif-id="' + esc(n.id) + '" data-read-url="' + esc(n.read_url) + '" role="link" tabindex="0">' +
            '<span class="notif-icon ' + esc(n.tone) + '"><i class="fa-solid ' + esc(n.icon) + '"></i></span>' +
            '<div><p>' + esc(n.before) + (n.strong ? '<strong>' + esc(n.strong) + '</strong>' : '') + esc(n.after) + '</p><small>' + esc(n.time) + '</small></div></li>';
        }).join(''));
      };

      var notifRefresh = function () {
        if (document.hidden || $notifList.closest('.dropdown-menu').hasClass('show')) return;
        $.ajax({ url: $notifList.data('feed-url'), dataType: 'json' })
          .done(function (res) { notifRender(res.items || []); notifCount(res.unread || 0); });
      };

      /* open one: mark it read, then go to the order / message / review it is about */
      $notifList.on('click keydown', 'li[data-read-url]', function (e) {
        if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
        e.preventDefault();
        var $li = $(this);
        $.ajax({ url: $li.data('read-url'), method: 'POST', dataType: 'json' })
          .done(function (res) {
            $li.removeClass('unread');
            notifCount(res.unread || 0);
            if (res.url) window.location.href = res.url;
          })
          .fail(function () { toast('Could not open this notification. Try again.', 'fa-triangle-exclamation'); });
      });

      $markAll.on('click', function () {
        var $btn = $(this).prop('disabled', true);
        $.ajax({ url: $notifList.data('read-all-url'), method: 'POST', dataType: 'json' })
          .done(function () { $notifList.find('li').removeClass('unread'); notifCount(0); })
          .fail(function () { toast('Could not mark notifications as read. Try again.', 'fa-triangle-exclamation'); })
          .always(function () { $btn.prop('disabled', false); });
      });

      /* light polling: once a minute while the tab is visible and the menu is closed */
      setInterval(notifRefresh, 60000);
      $(document).on('visibilitychange', function () { if (!document.hidden) notifRefresh(); });
    }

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

    /* ---------- live data (DashboardAnalyticsService) ---------- */
    var $cfg = $('#kpis'), cache = {};
    function prepare(d) { d.R = d.range; return d; }
    function fetchRange(key, done) {
      if (cache[key]) { done(cache[key]); return; }
      $.getJSON($cfg.data('data-url'), { range: key })
        .done(function (res) { cache[key] = prepare(res.data); done(cache[key]); })
        .fail(function () { toast('Could not load the dashboard figures. Try again.', 'fa-triangle-exclamation'); });
    }
    try { var first = prepare(JSON.parse($('#dashData').text())); cache[first.range.key] = first; } catch (e) {}

    var state = { range: '30d', measure: 'revenue', data: null };

    /* ---------- KPI cards ---------- */
    function deltaHtml(d, suffix) {
      if (d === null || d === undefined) return '—<small>vs previous</small>';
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
        $(this).find('[data-delta]').attr('class', 'delta' + (k.d === null ? '' : (k.d >= 0 ? ' up' : ' down'))).html(deltaHtml(k.d, k.pts ? ' pts' : '%'));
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
      var max = niceMax(Math.max.apply(null, vals) * 1.1 || 1);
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
      $('#trendDelta').attr('class', 'delta' + (k.d === null ? '' : (k.d >= 0 ? ' up' : ' down'))).html(deltaHtml(k.d));
      el.setAttribute('aria-label', (isRev ? 'Revenue' : 'Orders') + ' ' + D.R.note.toLowerCase() + ', total ' + (isRev ? money(total) : num(total)));
      $('#trendTable').html('<thead><tr><th scope="col">' + (D.R.unit === 'hour' ? 'Hour' : D.R.unit === 'month' ? 'Month' : 'Day') + '</th><th scope="col" class="text-end">' + (isRev ? 'Revenue' : 'Orders') + '</th></tr></thead><tbody>' +
        vals.map(function (v, i) { return '<tr><td>' + esc(labels[i]) + '</td><td class="text-end">' + (isRev ? money(v) : num(v)) + '</td></tr>'; }).join('') + '</tbody>');
    }

    /* ---------- service mix, add-ons, pairs ---------- */
    function renderMix() {
      var D = state.data, sumMix = D.mix.reduce(function (s, m) { return s + m.v; }, 0), total = sumMix || 1;
      $('#mixBar').html(D.mix.map(function (m) { var p = m.v / total * 100; return '<span style="width:' + p + '%;background:' + m.color + '" title="' + esc(m.name) + ': ' + money(m.v) + ' (' + p.toFixed(0) + '%)"></span>'; }).join(''));
      $('#mixLegend').html(D.mix.map(function (m) { return '<li><span class="sw" style="background:' + m.color + '"></span><span class="nm">' + esc(m.name) + '</span><span class="vl">' + money(m.v) + '</span><span class="pc">' + (m.v / total * 100).toFixed(0) + '%</span></li>'; }).join(''));
      if (!sumMix) $('#mixBar').html('');
      $('#addonList').html(D.addons.map(function (a) { return '<li><span>' + esc(a[0]) + '</span><strong>' + num(a[1]) + '</strong></li>'; }).join(''));
      $('#mixSub').text(D.R.note);
      $('#pairsSub').text('By orders, ' + D.R.note.toLowerCase());
      var maxP = D.pairs.length ? D.pairs[0][1] : 1;
      $('#pairs').html(D.pairs.length ? '' : '<li class="muted">No orders in this period.</li>');
      $('#pairs').append(D.pairs.map(function (p) { return '<li><span class="hb-name">' + esc(p[0]) + '</span><span class="hb-val">' + num(p[1]) + '</span><div class="hb-track"><span data-w="' + (p[1] / maxP * 100) + '"></span></div></li>'; }).join(''));
      growBars('#pairs');
    }
    function growBars(sel) { requestAnimationFrame(function () { $(sel).find('.hb-track span').each(function () { this.style.width = $(this).data('w') + '%'; }); }); }

    /* ---------- pipeline (live, rendered by the server) ---------- */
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

    /* ---------- linguists: rendered by the server ---------- */

    /* ---------- orders table (server-side filter, search and pages) ---------- */
    var tbl = { filter: 'all', q: '', page: 1, rows: [], xhr: null };
    var ordersUrl = $cfg.data('orders-url');
    function loadOrders() {
      if (!ordersUrl) return;
      if (tbl.xhr) tbl.xhr.abort();
      tbl.xhr = $.getJSON(ordersUrl, { filter: tbl.filter, q: tbl.q, page: tbl.page })
        .done(function (res) { renderOrders(res); })
        .fail(function (x) { if (x.statusText !== 'abort') toast('Could not load orders. Try again.', 'fa-triangle-exclamation'); });
    }
    function renderOrders(res) {
      var rows = tbl.rows = res.data, meta = res.meta;
      $('#ordersTable tbody').html(rows.map(function (o) {
        var st = o.status;
        return '<tr data-id="' + esc(o.number) + '">' +
          '<td class="col-check"><input type="checkbox" class="form-check-input row-check" aria-label="Select ' + esc(o.number) + '"></td>' +
          '<td data-label="Order"><a class="o-id" href="' + esc(o.url) + '">' + esc(o.number) + '<small>' + esc(o.service) + '</small></a></td>' +
          '<td data-label="Customer"><span class="o-cust"><span class="o-av" aria-hidden="true">' + esc(o.initials) + '</span><span><strong>' + esc(o.customer_name) + '</strong><small>' + esc(o.customer_email) + '</small></span></span></td>' +
          '<td data-label="Languages"><span class="o-lang">' + esc(o.source) + '<i class="fa-solid fa-arrow-right" aria-label="to"></i>' + esc(o.target) + '</span></td>' +
          '<td class="num" data-label="Amount">' + money(o.amount, 2) + '</td>' +
          '<td data-label="Status"><span class="status ' + esc(st.badge) + '"><i class="fa-solid ' + esc(st.icon) + '"></i>' + esc(st.label) + '</span></td>' +
          '<td data-label="Due"><span class="o-due' + (o.late ? ' late' : '') + '"><i class="fa-regular fa-clock"></i>' + esc(o.due) + '</span></td>' +
          '<td class="col-act"><div class="dropdown"><button type="button" class="row-menu" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for ' + esc(o.number) + '"><i class="fa-solid fa-ellipsis"></i></button>' +
          '<ul class="dropdown-menu dropdown-menu-end ad-menu"><li><a class="dropdown-item" href="' + esc(o.url) + '"><i class="fa-regular fa-eye"></i>View order</a></li>' +
          (o.assignable ? '<li><a class="dropdown-item" href="' + esc(o.url) + '#assign"><i class="fa-solid fa-user-plus"></i>Assign linguist</a></li>' : '') +
          '<li><a class="dropdown-item" href="mailto:' + esc(o.customer_email) + '"><i class="fa-regular fa-envelope"></i>Email customer</a></li><li><hr class="dropdown-divider"></li><li><a class="dropdown-item text-danger-soft" href="' + esc(o.url) + '#payments"><i class="fa-solid fa-rotate-left"></i>Issue refund</a></li></ul></div></td></tr>';
      }).join(''));
      $('#ordersEmpty').prop('hidden', rows.length > 0);
      $('#ordersCount').text(meta.total ? 'Showing ' + meta.from + '–' + meta.to + ' of ' + num(meta.total) + ' orders' : 'No orders');
      $('#ordersSub').text(rows.length + ' shown, newest first');
      $('.tab-line').each(function () { $(this).find('span').text(num(res.counts[$(this).data('filter')] || 0)); });
      renderPager(meta);
      $('#checkAll').prop('checked', false).prop('indeterminate', false);
      syncBulk();
    }
    function renderPager(meta) {
      var cur = meta.current_page, last = meta.last_page, html = '', from = Math.max(1, cur - 2), to = Math.min(last, from + 4);
      from = Math.max(1, Math.min(from, to - 4));
      html += '<li class="page-item' + (cur <= 1 ? ' disabled' : '') + '">' + (cur <= 1 ? '<span class="page-link"><i class="fa-solid fa-chevron-left"></i></span>' : '<a class="page-link" href="#" data-page="' + (cur - 1) + '" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></a>') + '</li>';
      for (var p = from; p <= to; p++) html += p === cur ? '<li class="page-item active"><span class="page-link">' + p + '</span></li>' : '<li class="page-item"><a class="page-link" href="#" data-page="' + p + '">' + p + '</a></li>';
      html += '<li class="page-item' + (cur >= last ? ' disabled' : '') + '">' + (cur >= last ? '<span class="page-link"><i class="fa-solid fa-chevron-right"></i></span>' : '<a class="page-link" href="#" data-page="' + (cur + 1) + '" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></a>') + '</li>';
      $('#ordersPager').html(last > 1 ? html : '');
    }
    function syncBulk() {
      var $c = $('#ordersTable .row-check'), n = $c.filter(':checked').length;
      $('#bulkBar').prop('hidden', n === 0); $('#bulkCount').text(n);
      $('#checkAll').prop('checked', n > 0 && n === $c.length).prop('indeterminate', n > 0 && n < $c.length);
      $c.each(function () { $(this).closest('tr').toggleClass('is-selected', this.checked); });
    }
    $('.tab-line').on('click', function () { $('.tab-line').removeClass('active').attr('aria-selected', 'false'); $(this).addClass('active').attr('aria-selected', 'true'); tbl.filter = $(this).data('filter'); tbl.page = 1; loadOrders(); });
    var st;
    $('#orderSearch').on('input', function () { var v = this.value; clearTimeout(st); st = setTimeout(function () { tbl.q = $.trim(v); tbl.page = 1; loadOrders(); }, 250); });
    $('#ordersPager').on('click', 'a[data-page]', function (e) { e.preventDefault(); tbl.page = $(this).data('page'); loadOrders(); });
    $('#checkAll').on('change', function () { $('#ordersTable .row-check').prop('checked', this.checked); syncBulk(); });
    $('#ordersTable').on('change', '.row-check', syncBulk);

    function csv(rows) {
      var head = ['Order', 'Customer', 'Email', 'From', 'To', 'Service', 'Amount', 'Status', 'Due'];
      var cell = function (c) { c = String(c); if (/^[=+\-@\t\r]/.test(c)) c = "'" + c; return '"' + c.replace(/"/g, '""') + '"'; };
      var body = rows.map(function (o) { return [o.number, o.customer_name, o.customer_email, o.source, o.target, o.service, Number(o.amount).toFixed(2), o.status.label, o.due].map(cell).join(','); });
      var blob = new Blob(['﻿' + head.join(',') + '\n' + body.join('\n')], { type: 'text/csv;charset=utf-8' });
      var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'burok-orders-' + new Date().toISOString().slice(0, 10) + '.csv';
      document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
    }
    var selectedIds = function () { return $('#ordersTable .row-check:checked').closest('tr').map(function () { return String($(this).data('id')); }).get(); };
    $('[data-bulk]').on('click', function () {
      var ids = selectedIds(), act = $(this).data('bulk');
      if (act === 'clear') { $('#ordersTable .row-check').prop('checked', false); syncBulk(); return; }
      if (act === 'export') { csv(tbl.rows.filter(function (o) { return ids.indexOf(o.number) > -1; })); toast(ids.length + (ids.length === 1 ? ' order' : ' orders') + ' exported.', 'fa-download'); return; }
      var modal = document.getElementById('bulkAssignModal');
      if (!modal) return;
      $(modal).find('[data-bulk-count]').text(ids.length);
      $('#bulkLinguist').removeClass('is-invalid').val('');
      bootstrap.Modal.getOrCreateInstance(modal).show();
    });
    $('#bulkAssignForm').on('submit', function (e) {
      e.preventDefault();
      var $f = $(this), $btn = $f.find('[type="submit"]'), ids = selectedIds(), linguist = $('#bulkLinguist').val();
      if (!linguist) { $('#bulkLinguist').addClass('is-invalid'); $f.find('[data-bulk-error]').text('Choose a linguist.'); return; }
      $btn.prop('disabled', true);
      $.ajax({ url: $cfg.data('assign-url'), method: 'POST', dataType: 'json', data: { orders: ids, linguist_id: linguist } })
        .done(function (res) {
          bootstrap.Modal.getOrCreateInstance(document.getElementById('bulkAssignModal')).hide();
          var failed = Object.keys(res.failed || {});
          toast(res.message + (failed.length ? ' ' + failed.length + ' skipped: ' + failed.map(function (n) { return n + ' (' + res.failed[n] + ')'; }).join('; ') : ''), 'fa-user-plus');
          loadOrders();
        })
        .fail(function (x) {
          var r = x.responseJSON || {}, msg = r.message || 'Could not assign the orders.';
          if (r.errors) msg = Object.keys(r.errors).map(function (k) { return r.errors[k][0]; })[0];
          if (r.failed) msg += ' ' + Object.keys(r.failed).map(function (n) { return n + ': ' + r.failed[n]; }).join('; ');
          $('#bulkLinguist').addClass('is-invalid'); $f.find('[data-bulk-error]').text(msg);
        })
        .always(function () { $btn.prop('disabled', false); });
    });
    $('#exportCsv').on('click', function () {
      var url = $cfg.data('export-url');
      if (!url) return;
      window.location.href = url + '?range=' + encodeURIComponent(state.range);
      toast('Orders for ' + (state.data ? state.data.R.note.toLowerCase() : 'this period') + ' are downloading as CSV.', 'fa-download');
    });

    /* ---------- range + measure ---------- */
    function load(range) {
      state.range = range;
      fetchRange(range, function (data) {
        if (state.range !== range) return;
        state.data = data;
        renderKpis(); renderMix(); drawTrend();
      });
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

    load($('[data-range].active').data('range') || '30d');
    loadOrders();
  });
})(jQuery);
