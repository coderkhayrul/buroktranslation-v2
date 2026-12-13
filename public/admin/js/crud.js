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

    /* repeating rows (e.g. language pairs): <div data-repeater data-max="20"> rows ... <template data-repeater-template>
       with __INDEX__ in names/ids, <button data-repeater-add>, and <button data-repeater-remove> in each row */
    $('[data-repeater]').each(function () {
      var $box = $(this), tpl = $box.find('template[data-repeater-template]')[0];
      var max = parseInt($box.data('max'), 10) || 20, next = $box.find('[data-repeater-row]').length;
      function sync() {
        var n = $box.find('[data-repeater-row]').length;
        $box.find('[data-repeater-remove]').prop('hidden', n <= 1);
        $box.find('[data-repeater-add]').prop('hidden', n >= max);
      }
      $box.on('click', '[data-repeater-add]', function () {
        var html = tpl.innerHTML.replace(/__INDEX__/g, String(next++));
        var $row = $(html).insertBefore($(this));
        $row.find('select, input').first().trigger('focus');
        sync();
      });
      $box.on('click', '[data-repeater-remove]', function () {
        $(this).closest('[data-repeater-row]').remove();
        sync();
      });
      sync();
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
