/* =============================================================
   Burok Translation — Customer reviews (reviews.html)
   Filters, search, sorting, "show more", helpful votes and the
   write-a-review form. Connect the form to your server in the
   submit handler.
============================================================= */
(function ($) {
  'use strict';

  var PAGE_SIZE = 6;

  $(function () {
    var $grid = $('#rvGrid');
    if (!$grid.length) return;

    var $cards = $grid.children('.rv-card');
    var state = { filter: 'all', query: '', sort: 'newest', shown: PAGE_SIZE };

    function matches($c) {
      if (state.filter !== 'all' && $c.data('cat') !== state.filter) return false;
      if (state.query && $c.text().toLowerCase().indexOf(state.query) === -1) return false;
      return true;
    }

    function sortCards() {
      var list = $cards.get().sort(function (a, b) {
        var A = $(a), B = $(b);
        if (state.sort === 'helpful') return B.data('helpful') - A.data('helpful');
        if (state.sort === 'high') return B.data('rating') - A.data('rating') || (B.data('date') > A.data('date') ? 1 : -1);
        if (state.sort === 'low') return A.data('rating') - B.data('rating') || (B.data('date') > A.data('date') ? 1 : -1);
        return B.data('date') > A.data('date') ? 1 : -1;
      });
      $grid.append(list);
    }

    function render() {
      sortCards();
      var visible = 0, total = 0;
      $grid.children('.rv-card').each(function () {
        var $c = $(this), ok = matches($c);
        if (ok) total++;
        var show = ok && total <= state.shown;
        $c.toggleClass('d-none', !show);
        if (show) visible++;
      });
      $('#rvEmpty').toggle(total === 0);
      $('#rvMore').toggle(total > state.shown);
      $('#rvCountLine').text(total ? 'Showing ' + visible + ' of ' + total + (total === 1 ? ' review' : ' reviews') : '');
    }

    $('.rv-filter').on('click', function () {
      $('.rv-filter').removeClass('active').attr('aria-pressed', 'false');
      $(this).addClass('active').attr('aria-pressed', 'true');
      state.filter = $(this).data('filter');
      state.shown = PAGE_SIZE;
      render();
    });

    var searchTimer;
    $('#rvSearch').on('input', function () {
      var v = $.trim($(this).val()).toLowerCase();
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () { state.query = v; state.shown = PAGE_SIZE; render(); }, 150);
    });

    $('#rvSort').on('change', function () { state.sort = this.value; render(); });

    $('#rvMore').on('click', function () {
      var before = state.shown;
      state.shown += PAGE_SIZE;
      render();
      // move focus to the first newly shown review for keyboard users
      $grid.children('.rv-card:not(.d-none)').eq(before).attr('tabindex', '-1').trigger('focus');
    });

    $('#rvReset').on('click', function () {
      state = { filter: 'all', query: '', sort: state.sort, shown: PAGE_SIZE };
      $('#rvSearch').val('');
      $('.rv-filter').removeClass('active').filter('[data-filter="all"]').addClass('active');
      render();
    });

    /* helpful votes (remembered on this device when storage is available) */
    var voted = {};
    try { voted = JSON.parse(localStorage.getItem('burokHelpful') || '{}'); } catch (e) { voted = {}; }
    $cards.each(function (i) {
      if (voted[i]) {
        var $b = $(this).find('.rv-helpful').addClass('on').attr('aria-pressed', 'true');
        $b.find('i').removeClass('fa-regular').addClass('fa-solid');
        $b.find('.rv-count').text($(this).data('helpful') + 1);
      }
    });
    $grid.on('click', '.rv-helpful', function () {
      var $card = $(this).closest('.rv-card'), i = $cards.index($card);
      var on = !$(this).hasClass('on');
      $(this).toggleClass('on', on).attr('aria-pressed', on)
        .find('i').toggleClass('fa-regular', !on).toggleClass('fa-solid', on);
      $(this).find('.rv-count').text($card.data('helpful') + (on ? 1 : 0));
      if (on) voted[i] = 1; else delete voted[i];
      try { localStorage.setItem('burokHelpful', JSON.stringify(voted)); } catch (e) { /* storage unavailable */ }
    });

    render();

    /* ---------- Write a review ---------- */
    var $form = $('#reviewForm');
    function setError($el, bad) {
      $el.toggleClass('is-invalid', bad).closest('.field').toggleClass('has-error', bad);
      return !bad;
    }
    $form.on('change', 'input[name="rate"]', function () { $(this).closest('.field').removeClass('has-error'); });
    $form.on('input', '.is-invalid', function () {
      var v = $.trim($(this).val());
      if (this.id === 'rvText' ? v.length >= 20 : v !== '') setError($(this), false);
    });

    $form.on('submit', function (e) {
      e.preventDefault();
      var ok = true;
      var rated = $form.find('input[name="rate"]:checked').length > 0;
      $form.find('.star-input').closest('.field').toggleClass('has-error', !rated);
      ok = rated && ok;
      ok = setError($('#rvName'), $.trim($('#rvName').val()) === '') && ok;
      ok = setError($('#rvOrder'), $.trim($('#rvOrder').val()) === '') && ok;
      ok = setError($('#rvText'), $.trim($('#rvText').val()).length < 20) && ok;
      if (!ok) return;

      var $btn = $('#reviewBtn').prop('disabled', true)
        .html('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>Submitting');
      setTimeout(function () {
        $('#reviewFormPanel').prop('hidden', true);
        $('#reviewDone').prop('hidden', false);
        $btn.prop('disabled', false).text('Submit review');
      }, 900);
    });

    $('#writeReview').on('hidden.bs.modal', function () {
      if (!$('#reviewDone').prop('hidden')) {
        $form[0].reset();
        $form.find('.has-error').removeClass('has-error');
        $form.find('.is-invalid').removeClass('is-invalid');
        $('#reviewFormPanel').prop('hidden', false);
        $('#reviewDone').prop('hidden', true);
      }
    });
  });
})(jQuery);
