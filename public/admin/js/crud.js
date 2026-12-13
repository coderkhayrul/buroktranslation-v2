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

    /* prevent double submits on admin forms; data-busy swaps the label */
    $('form.ad-form').on('submit', function () {
      $(this).find('[type="submit"]').prop('disabled', true).each(function () {
        var busy = $(this).data('busy');
        if (busy) $(this).text(busy);
      });
    });

    /* show a block only for some values of a field: data-show-when="mailer=smtp|ses" (checkbox: =1) */
    function fieldValue($form, name) {
      var $box = $form.find('input[type="checkbox"][name="' + name + '"]');
      if ($box.length) return $box.is(':checked') ? '1' : '0';
      return String($form.find('[name="' + name + '"]').last().val());
    }
    function paintConditions() {
      $('[data-show-when]').each(function () {
        var rule = String($(this).data('show-when')).split('='),
            $form = $(this).closest('form');
        $(this).toggleClass('d-none', rule[1].split('|').indexOf(fieldValue($form, rule[0])) === -1);
      });
    }
    $(document).on('change', 'select, input[type="checkbox"]', paintConditions);
    paintConditions();

    /* character counters: <span data-count-for="fieldId" data-max="160"> */
    $('[data-count-for]').each(function () {
      var $count = $(this), max = Number($count.data('max')), $field = $('#' + $count.data('count-for'));
      function paint() {
        var length = String($field.val() || '').length;
        $count.text(length + ' / ' + max).toggleClass('over', length > max);
      }
      $field.on('input', paint);
      paint();
    });

    /* email templates: insert a placeholder into the last focused field */
    var $lastField = $('#f_body');
    $('#templateForm').on('focus', 'input[type="text"], textarea', function () { $lastField = $(this); });
    $('[data-insert]').on('click', function () {
      var el = $lastField.get(0), text = String($(this).data('insert'));
      if (!el) return;
      var start = el.selectionStart || 0, end = el.selectionEnd || 0;
      el.value = el.value.slice(0, start) + text + el.value.slice(end);
      el.focus();
      el.setSelectionRange(start + text.length, start + text.length);
    });

    /* icon fields: live preview of a Font Awesome icon name */
    $('[data-icon-input]').on('input', function () {
      var name = $.trim($(this).val());
      if (/^fa-[a-z0-9-]+$/.test(name)) $('[data-icon-preview]').attr('class', 'fa-solid ' + name);
    });

    /* image fields: preview the picked file */
    $('.img-field input[type="file"]').on('change', function () {
      var file = this.files && this.files[0], $preview = $('[data-preview-for="' + this.id + '"]');
      if (!file || !/^image\//.test(file.type)) return;
      var url = URL.createObjectURL(file);
      $preview.empty().append($('<img>', { src: url, alt: 'Selected image' }));
    });
  });
})(jQuery);
