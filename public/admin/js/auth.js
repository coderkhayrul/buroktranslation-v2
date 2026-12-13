/* =============================================================
   Burok Translation — Staff sign-in (admin + linguist portals)
   Requires: jQuery 3.x, Bootstrap 5 bundle.
   Theme key is shared with admin.js so the choice carries over.
============================================================= */
(function ($) {
  'use strict';

  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  var html = document.documentElement;
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }

  function setError($input, hasError) {
    $input.toggleClass('is-invalid', hasError).closest('.field').toggleClass('has-error', hasError);
    $input.attr('aria-invalid', hasError ? 'true' : null);
    return !hasError;
  }
  function invalid(el) {
    var $el = $(el), val = $.trim($el.val());
    if (el.required && val === '') return true;
    if (el.type === 'email' && val !== '' && !EMAIL_RE.test(val)) return true;
    if ($el.data('minlength') && $el.val().length < $el.data('minlength')) return true;
    if ($el.data('match') && $el.val() !== $($el.data('match')).val()) return true;
    return false;
  }

  $(function () {

    /* theme */
    function paintThemeBtn() {
      var dark = html.getAttribute('data-theme') === 'dark';
      $('#themeToggle').attr('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode')
        .find('i').attr('class', dark ? 'fa-solid fa-sun' : 'fa-solid fa-moon');
    }
    $('#themeToggle').on('click', function () {
      var dark = html.getAttribute('data-theme') !== 'dark';
      html.setAttribute('data-theme', dark ? 'dark' : 'light');
      store('burokAdminTheme', dark ? 'dark' : 'light');
      paintThemeBtn();
    });
    paintThemeBtn();

    /* show / hide password */
    $('.pa-pw-toggle').on('click', function () {
      var $in = $($(this).data('target'));
      var show = $in.attr('type') === 'password';
      $in.attr('type', show ? 'text' : 'password');
      $(this).attr('aria-label', show ? 'Hide password' : 'Show password')
             .find('i').toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show);
    });

    /* clear an error once fixed */
    $('.pa-form').on('input', '.is-invalid', function () { if (!invalid(this)) setError($(this), false); });

    /* validate, then submit to the server */
    $('.pa-form').on('submit', function (e) {
      var $form = $(this), ok = true;
      $form.find('input').not('[type="hidden"], [type="checkbox"], :disabled').each(function () {
        ok = setError($(this), invalid(this)) && ok;
      });
      if (!ok) { e.preventDefault(); $form.find('.is-invalid').first().trigger('focus'); return; }
      var $btn = $form.find('[type="submit"]').first();
      $btn.data('label', $btn.html()).prop('disabled', true)
          .html('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>' + ($btn.data('busy') || 'Please wait'));
    });

    $(window).on('pageshow', function (e) {
      if (!e.originalEvent.persisted) return;
      $('.pa-form [type="submit"]').each(function () { var $b = $(this); if ($b.data('label')) $b.prop('disabled', false).html($b.data('label')); });
    });

    $('#year').text(new Date().getFullYear());
  });
})(jQuery);
