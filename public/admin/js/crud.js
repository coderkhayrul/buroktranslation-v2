/* =============================================================
   Burok Translation — Admin list and form helpers
   Requires: jQuery 3.x (loaded after admin.js)
============================================================= */
(function ($) {
  'use strict';

  $(function () {
    /* confirm destructive forms: <form data-confirm="Remove this?"> */
    $(document).on('submit', 'form[data-confirm]', function (e) {
      if (!window.confirm($(this).data('confirm'))) e.preventDefault();
    });

    /* permission groups: toggle every box in the group */
    $('[data-check-group]').each(function () {
      var $btn = $(this), $boxes = $btn.closest('.perm-group').find('input[type="checkbox"]');
      function paint() { $btn.text($boxes.length === $boxes.filter(':checked').length ? 'Clear' : 'Select all'); }
      $btn.on('click', function () {
        var all = $boxes.length === $boxes.filter(':checked').length;
        $boxes.prop('checked', !all);
        paint();
      });
      $boxes.on('change', paint);
      paint();
    });

    /* prevent double submits on admin forms */
    $('form.ad-form').on('submit', function () {
      $(this).find('[type="submit"]').prop('disabled', true);
    });
  });
})(jQuery);
