/* =============================================================
   Burok Translation — Log in & register (login.html, register.html)
   Requires: jQuery 3.x, Bootstrap 5 bundle, main.js
   -------------------------------------------------------------
   Note for the backend: the setTimeout calls below stand in for
   requests to your server. Replace them with real API calls.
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
    } else {
      $btn.prop('disabled', false).html($btn.data('label'));
    }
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
    $('.auth-form, #resetForm').on('input change', '.is-invalid', function () {
      var ok = this.type === 'checkbox' ? this.checked : $.trim($(this).val()) !== '';
      if (ok && this.type === 'email') ok = EMAIL_RE.test($.trim($(this).val()));
      if (ok) setError($(this), false);
    });

    /* ---------- Social buttons (connect your OAuth provider here) ---------- */
    $('.btn-social').on('click', function (e) {
      e.preventDefault();
      // e.g. window.location = '/auth/' + $(this).data('provider');
    });

    /* ---------- LOG IN ---------- */
    var $login = $('#loginForm');
    if ($login.length) {
      $login.on('submit', function (e) {
        e.preventDefault();
        var ok = true;
        ok = setError($('#loginEmail'), !EMAIL_RE.test($.trim($('#loginEmail').val()))) && ok;
        ok = setError($('#loginPassword'), $('#loginPassword').val() === '') && ok;
        if (!ok) { focusFirstError($login); return; }

        var $btn = $('#loginBtn');
        busy($btn, true, 'Logging in');
        $('#loginAlert').removeClass('show');

        // Replace with your login request. On failure, show the error alert:
        // $('#loginAlert').addClass('show error').html('<i class="fa-solid fa-circle-exclamation"></i>That email and password don\'t match. Try again or reset your password.');
        setTimeout(function () {
          $('#loginAlert').attr('class', 'auth-alert show success')
            .html('<i class="fa-solid fa-circle-check"></i>You\'re logged in. Taking you to your account.');
          setTimeout(function () { window.location.href = 'index.html'; }, 1200);
        }, 1000);
      });

      /* forgot password */
      $('#resetForm').on('submit', function (e) {
        e.preventDefault();
        var email = $.trim($('#resetEmail').val());
        if (!setError($('#resetEmail'), !EMAIL_RE.test(email))) { $('#resetEmail').trigger('focus'); return; }
        var $btn = $('#resetBtn');
        busy($btn, true, 'Sending');
        setTimeout(function () {
          busy($btn, false);
          $('#resetSentTo').text(email);
          $('#forgotForm').prop('hidden', true);
          $('#forgotDone').prop('hidden', false);
        }, 900);
      });
      $('#forgotModal').on('show.bs.modal', function () {
        $('#resetEmail').val($.trim($('#loginEmail').val()));
        $('#forgotForm').prop('hidden', false);
        $('#forgotDone').prop('hidden', true);
      }).on('shown.bs.modal', function () { $('#resetEmail').trigger('focus'); });
    }

    /* ---------- REGISTER ---------- */
    var $reg = $('#registerForm');
    if ($reg.length) {

      // business accounts ask for a company name
      $('input[name="accountType"]').on('change', function () {
        var biz = this.value === 'business';
        $('#companyField').prop('hidden', !biz);
        $('#company').prop('required', biz);
        if (!biz) setError($('#company'), false);
      });

      // password rules + strength meter
      function rules(pw) {
        return {
          length: pw.length >= 8,
          'case': /[a-z]/.test(pw) && /[A-Z]/.test(pw),
          number: /\d/.test(pw)
        };
      }
      $('#regPassword').on('input', function () {
        var pw = this.value, r = rules(pw);
        var score = (r.length ? 1 : 0) + (r['case'] ? 1 : 0) + (r.number ? 1 : 0) + (pw.length >= 12 && /[^A-Za-z0-9]/.test(pw) ? 1 : 0);
        $('.pw-meter').attr('data-score', pw ? score : 0);
        $.each(r, function (k, v) { $('.pw-rules [data-rule="' + k + '"]').toggleClass('ok', v); });
        if ($('#regConfirm').val()) setError($('#regConfirm'), $('#regConfirm').val() !== pw);
      });
      $('#regConfirm').on('input', function () {
        if ($(this).hasClass('is-invalid')) setError($(this), this.value !== $('#regPassword').val());
      });

      $reg.on('submit', function (e) {
        e.preventDefault();
        var ok = true, pw = $('#regPassword').val(), r = rules(pw);
        ok = setError($('#firstName'), $.trim($('#firstName').val()) === '') && ok;
        ok = setError($('#lastName'), $.trim($('#lastName').val()) === '') && ok;
        if ($('#company').prop('required')) ok = setError($('#company'), $.trim($('#company').val()) === '') && ok;
        ok = setError($('#regEmail'), !EMAIL_RE.test($.trim($('#regEmail').val()))) && ok;
        ok = setError($('#regPassword'), !(r.length && r['case'] && r.number)) && ok;
        ok = setError($('#regConfirm'), !$('#regConfirm').val() || $('#regConfirm').val() !== pw) && ok;
        ok = setError($('#regTerms'), !$('#regTerms').is(':checked')) && ok;
        if (!ok) { focusFirstError($reg); return; }

        var $btn = $('#registerBtn');
        busy($btn, true, 'Creating account');
        // Replace with your sign-up request.
        setTimeout(function () {
          $('#verifyEmail').text($.trim($('#regEmail').val()));
          $('#registerPanel').prop('hidden', true);
          $('#verifyPanel').prop('hidden', false);
          window.scrollTo({ top: 0, behavior: 'smooth' });
        }, 1100);
      });

      // resend with a 30-second cooldown
      $('#resendBtn').on('click', function () {
        var $b = $(this), left = 30;
        $b.prop('disabled', true).text('Email sent. Resend in ' + left + 's');
        var t = setInterval(function () {
          left -= 1;
          if (left <= 0) { clearInterval(t); $b.prop('disabled', false).text('Resend email'); }
          else $b.text('Email sent. Resend in ' + left + 's');
        }, 1000);
      });
    }
  });

})(jQuery);
