/* =============================================================
   Burok Translation — Become a translator (translator.html)
   Application form: language pairs, hours, CV upload, validation.
   Submits as multipart AJAX to the form's action; server errors show in the same slots.
============================================================= */
(function ($) {
  'use strict';

  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  var MAX_PAIRS = 5, MAX_CV_MB = 10;

  function setError($el, bad) {
    $el.toggleClass('is-invalid', bad).closest('.field, .form-check').toggleClass('has-error', bad);
    $el.attr('aria-invalid', bad ? 'true' : null);
    return !bad;
  }

  $(function () {
    var $form = $('#applyForm');
    if (!$form.length) return;

    /* ---------- Language pairs ---------- */
    var tpl = document.getElementById('pairTpl');
    var pairId = 0;
    function addPair() {
      var $row = $(tpl.content.cloneNode(true)).children('.pair-row');
      pairId++;
      $row.find('select').each(function () {
        var from = this.classList.contains('pair-from');
        var id = (from ? 'pairFrom' : 'pairTo') + pairId;
        $(this).attr({ id: id, name: 'pairs[' + pairId + '][' + (from ? 'source' : 'target') + '_language_id]' }).prev('label').attr('for', id);
      });
      $('#pairList').append($row);
      updatePairs();
      return $row;
    }
    function updatePairs() {
      var n = $('#pairList .pair-row').length;
      $('#pairList .pair-remove').prop('hidden', n === 1);
      $('#addPair').prop('hidden', n >= MAX_PAIRS);
    }
    $('#addPair').on('click', function () { addPair().find('.pair-from').trigger('focus'); });
    $('#pairList').on('click', '.pair-remove', function () {
      $(this).closest('.pair-row').remove();
      updatePairs();
    }).on('change', 'select', function () {
      if ($(this).closest('fieldset').hasClass('has-error')) validatePairs();
    });
    addPair();

    function validatePairs() {
      var ok = false, allValid = true;
      $('#pairList .pair-row').each(function () {
        var f = $(this).find('.pair-from').val(), t = $(this).find('.pair-to').val();
        var rowOk = f && t && f !== t;
        $(this).find('select').toggleClass('is-invalid', !rowOk);
        if (rowOk) ok = true; else allValid = false;
      });
      var good = ok && allValid;
      $('#pairList').closest('fieldset').toggleClass('has-error', !good);
      return good;
    }

    /* ---------- Hours ---------- */
    var $hours = $('#aHours');
    function paintHours() {
      var pct = ($hours.val() - $hours.attr('min')) / ($hours.attr('max') - $hours.attr('min')) * 100;
      $hours.css('--fill', pct + '%');
      $('#aHoursOut').text($hours.val() === $hours.attr('max') ? '40+ h' : $hours.val() + ' h');
    }
    $hours.on('input', paintHours);
    paintHours();

    /* ---------- CV upload ---------- */
    var cvDefault = $('#cvText').html(), cvFile = null;
    $('#aCv').on('change', function () {
      var f = this.files[0];
      if (!f) return;
      var ext = (f.name.split('.').pop() || '').toLowerCase();
      if (['pdf', 'doc', 'docx'].indexOf(ext) === -1 || f.size > MAX_CV_MB * 1048576) {
        $('#cvError').text(f.size > MAX_CV_MB * 1048576 ? f.name + ' is larger than 10 MB.' : f.name + ' is not a PDF or Word file.');
        $(this).closest('.field').addClass('has-error');
        this.value = '';
        return;
      }
      cvFile = f;
      $(this).closest('.field').removeClass('has-error');
      $('#cvText').text(f.name);
      $('.apply-card .attach').addClass('has-file');
      $('#cvClear').prop('hidden', false);
    });
    $('#cvClear').on('click', function (e) {
      e.preventDefault();
      cvFile = null;
      $('#aCv').val('');
      $('#cvText').html(cvDefault);
      $('.apply-card .attach').removeClass('has-file');
      $(this).prop('hidden', true);
    });

    /* ---------- Validation ---------- */
    $form.on('input change', '.is-invalid', function () {
      var v = $.trim($(this).val());
      var ok = this.type === 'checkbox' ? this.checked : (this.type === 'email' ? EMAIL_RE.test(v) : v !== '');
      if (ok && !$(this).closest('#pairList').length) setError($(this), false);
    });

    $form.on('submit', function (e) {
      e.preventDefault();
      var ok = true;
      ok = setError($('#aName'), $.trim($('#aName').val()).length < 2) && ok;
      ok = setError($('#aEmail'), !EMAIL_RE.test($.trim($('#aEmail').val()))) && ok;
      ok = setError($('#aCountry'), !$('#aCountry').val()) && ok;
      ok = validatePairs() && ok;
      ok = setError($('#aYears'), !$('#aYears').val()) && ok;
      if (!cvFile) { $('#cvError').text('Upload your CV as a PDF or Word file.'); $('#aCv').closest('.field').addClass('has-error'); ok = false; }
      var link = $.trim($('#aLink').val());
      ok = setError($('#aLink'), link !== '' && !/^https?:\/\/\S+\.\S+/.test(link)) && ok;
      ok = setError($('#aConsent'), !$('#aConsent').is(':checked')) && ok;

      if (!ok) {
        var $first = $form.find('.has-error').first();
        var top = $first.offset().top - ($('#mainNav').outerHeight() || 70) - 24;
        window.scrollTo({ top: top, behavior: 'smooth' });
        setTimeout(function () { $first.find('input, select').filter(':visible').first().trigger('focus'); }, 400);
        return;
      }

      var $btn = $('#applyBtn').prop('disabled', true);
      var btnHtml = $btn.html();
      $btn.html('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>Submitting');

      var data = new FormData($form[0]);
      data.set('cv', cvFile);

      $.ajax({ url: $form.attr('action'), method: 'POST', data: data, processData: false, contentType: false, dataType: 'json' })
        .done(function (res) {
          $('#applyName').text(res.first_name);
          $('#applyEmail').text(res.email);
          $('#applyRef').text(res.reference);
          $form.prop('hidden', true);
          $('#applyDone').prop('hidden', false);
          var top = $('#applyDone').offset().top - ($('#mainNav').outerHeight() || 70) - 24;
          window.scrollTo({ top: top, behavior: 'smooth' });
        })
        .fail(function (xhr) {
          showServerErrors(xhr);
        })
        .always(function () {
          $btn.prop('disabled', false).html(btnHtml);
        });
    });

    /* ---------- Server-side errors (422) in the same places as the browser checks ---------- */
    var FIELD = { full_name: '#aName', email: '#aEmail', phone: '#aPhone', country: '#aCountry', experience: '#aYears', portfolio_url: '#aLink', consent: '#aConsent' };
    function showServerErrors(xhr) {
      var errors = (xhr.responseJSON && xhr.responseJSON.errors) || {};
      if (xhr.status !== 422) {
        errors = { email: [xhr.status === 429 ? 'Too many applications from this connection. Please try again later.' : 'Something went wrong. Please try again in a moment.'] };
      }
      $.each(errors, function (key, messages) {
        var msg = messages[0];
        if (key.indexOf('pairs') === 0) {
          $('#pairError').text(msg).closest('fieldset').addClass('has-error');
        } else if (key === 'cv') {
          $('#cvError').text(msg).closest('.field').addClass('has-error');
        } else if (FIELD[key]) {
          setError($(FIELD[key]), true);
          $(FIELD[key]).closest('.field, .form-check').find('.field-error').first().text(msg);
        }
      });
      var $first = $form.find('.has-error').first();
      if ($first.length) {
        window.scrollTo({ top: $first.offset().top - ($('#mainNav').outerHeight() || 70) - 24, behavior: 'smooth' });
      }
    }

    /* ---------- Mobile apply bar: shown between the hero and the form ---------- */
    var bar = document.getElementById('applyBar');
    var heroEl = document.querySelector('.tr-hero'), applyEl = document.getElementById('apply');
    var ticking = false;
    function updateBar() {
      ticking = false;
      if (!bar || !heroEl || !applyEl) return;
      var vh = window.innerHeight;
      var heroGone = heroEl.getBoundingClientRect().bottom < 0;
      var formBelow = applyEl.getBoundingClientRect().top > vh;
      bar.classList.toggle('show', heroGone && formBelow);
    }
    $(window).on('scroll resize', function () {
      if (!ticking) { ticking = true; window.requestAnimationFrame(updateBar); }
    });
    updateBar();
  });
})(jQuery);
