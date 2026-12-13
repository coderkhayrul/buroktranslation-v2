/* =============================================================
   Burok Translation — Customer auth pages (resources/views/auth/*)
   Requires: jQuery 3.x, Bootstrap 5 bundle, main.js
   -------------------------------------------------------------
   Same field behaviour as the static design (validation, password
   toggle, strength meter, account type), but valid forms are
   submitted to Laravel instead of being simulated.
============================================================= */
(function ($) {
  'use strict';

  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  function setError($input, hasError) {
    $input.toggleClass('is-invalid', hasError).closest('.field, .form-check').toggleClass('has-error', hasError);
    $input.attr('aria-invalid', hasError ? 'true' : null);
    return !hasError;
  }
  function focusFirstError($form) {
    var $f = $form.find('.is-invalid').first();
    if ($f.length) $f.trigger('focus');
  }
  function busy($btn, on, label) {
    if (on) {
      $btn.data('label', $btn.html()).prop('disabled', true)
          .html('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>' + label);
    } else if ($btn.data('label')) {
      $btn.prop('disabled', false).html($btn.data('label'));
    }
  }
  function rules(pw) {
    return {
      length: pw.length >= 8,
      'case': /[a-z]/.test(pw) && /[A-Z]/.test(pw),
      number: /\d/.test(pw)
    };
  }
  function passes(r) { return r.length && r['case'] && r.number; }

  function invalid(el) {
    var $el = $(el), val = $.trim($el.val());
    if (el.type === 'checkbox') return el.required && !el.checked;
    if (el.required && val === '') return true;
    if (el.type === 'email' && val !== '' && !EMAIL_RE.test(val)) return true;
    if ($el.is('[data-pw-rules]') && !passes(rules($el.val()))) return true;
    if ($el.data('match') && $el.val() !== $($el.data('match')).val()) return true;
    return false;
  }

  $(function () {

    /* ---------- Show / hide password ---------- */
    $('.pw-toggle').on('click', function () {
      var $in = $($(this).data('target'));
      var show = $in.attr('type') === 'password';
      $in.attr('type', show ? 'text' : 'password');
      $(this).attr('aria-label', show ? 'Hide password' : 'Show password')
             .find('i').toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show);
    });

    /* clear an error once the field is fixed */
    $('.auth-form').on('input change', '.is-invalid', function () {
      if (!invalid(this)) setError($(this), false);
    });

    /* ---------- Social buttons (connect your OAuth provider here) ---------- */
    $('.btn-social').on('click', function (e) {
      if ($(this).attr('href') === '#') e.preventDefault();
    });

    /* ---------- Account type: business asks for a company name ---------- */
    $('input[name="account_type"]').on('change', function () {
      var biz = this.value === 'business';
      $('#companyField').prop('hidden', !biz);
      $('#company').prop('required', biz);
      if (!biz) setError($('#company'), false);
    });

    /* ---------- Password rules + strength meter ---------- */
    $('[data-pw-rules]').on('input', function () {
      var pw = this.value, r = rules(pw), $form = $(this).closest('form');
      var score = (r.length ? 1 : 0) + (r['case'] ? 1 : 0) + (r.number ? 1 : 0) + (pw.length >= 12 && /[^A-Za-z0-9]/.test(pw) ? 1 : 0);
      $form.find('.pw-meter').attr('data-score', pw ? score : 0);
      $.each(r, function (k, v) { $form.find('.pw-rules [data-rule="' + k + '"]').toggleClass('ok', v); });
      var $confirm = $form.find('[data-match="#' + this.id + '"]');
      if ($confirm.val()) setError($confirm, $confirm.val() !== pw);
    });

    /* ---------- Validate, then submit to the server ---------- */
    $('.auth-form').on('submit', function (e) {
      var $form = $(this), ok = true;
      $form.find('input').not('[type="hidden"], :disabled').each(function () {
        if ($(this).closest('[hidden]').length) return;
        ok = setError($(this), invalid(this)) && ok;
      });
      if (!ok) { e.preventDefault(); focusFirstError($form); return; }
      var $btn = $form.find('[type="submit"]').first();
      busy($btn, true, $btn.data('busy') || 'Please wait');
    });

    /* resend verification email */
    $('#resendForm').on('submit', function () {
      busy($('#resendBtn'), true, 'Sending');
    });

    /* restore buttons when the page comes back from the back/forward cache */
    $(window).on('pageshow', function (e) {
      if (e.originalEvent.persisted) $('.auth-form [type="submit"], #resendBtn').each(function () { busy($(this), false); });
    });
  });

})(jQuery);
