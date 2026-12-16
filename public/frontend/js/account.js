/* Customer portal: confirm before destructive actions, and stop double submits. */
$(function () {
  'use strict';

  $(document).on('submit', 'form[data-confirm]', function (e) {
    if (!window.confirm($(this).data('confirm'))) {
      e.preventDefault();
      e.stopImmediatePropagation();
    }
  });

  $(document).on('submit', 'form', function () {
    var $form = $(this);
    if ($form.data('submitting')) { return false; }
    $form.data('submitting', true);
    $form.find('button[type="submit"]').prop('disabled', true).attr('aria-busy', 'true');
  });

  // Team role select: saves as soon as it changes.
  $(document).on('change', 'select[data-autosubmit]', function () {
    var form = this.form;
    if (form.requestSubmit) { form.requestSubmit(); } else { $(form).trigger('submit'); }
  });

  // A page restored from the back/forward cache must be usable again.
  $(window).on('pageshow', function () {
    $('form').removeData('submitting').find('button[type="submit"]').prop('disabled', false).removeAttr('aria-busy');
  });
});
