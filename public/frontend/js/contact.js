/* =============================================================
   Burok Translation — Contact page
   The form posts to its action (POST /contact, JSON) when it has one;
   the static design page (no action) keeps the old preview behaviour.
============================================================= */
(function ($) {
  'use strict';

  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  function setError($el, bad) {
    $el.toggleClass('is-invalid', bad).closest('.field').toggleClass('has-error', bad);
    $el.attr('aria-invalid', bad ? 'true' : null);
    return !bad;
  }

  $(function () {
    var $form = $('#msgForm');
    if (!$form.length) return;

    /* topic: from links like contact.html?topic=business */
    var topic = new URLSearchParams(window.location.search).get('topic');
    if (topic && $('#cTopic option[value="' + topic + '"]').length) $('#cTopic').val(topic);

    function topicFields() {
      var t = $('#cTopic').val();
      $('#orderNumberField').prop('hidden', t !== 'order');
      $('#companyRow').prop('hidden', t !== 'business');
      if (t !== 'order') setError($('#cOrder'), false);
    }
    $('#cTopic').on('change', topicFields);
    topicFields();

    /* character counter */
    $('#cMessage').on('input', function () {
      $('#charCount').text(this.value.length + ' / 1000').toggleClass('near', this.value.length > 900);
    });

    /* attachment */
    var defaultAttach = $('#attachText').html();
    $('#cFile').on('change', function () {
      var f = this.files[0];
      $('#attachError').text('').closest('.col-12').removeClass('has-error');
      if (!f) return;
      if (f.size > 25 * 1048576) {
        $('#attachError').text(f.name + ' is larger than 25 MB. Email it to us instead.').closest('.col-12').addClass('has-error');
        this.value = '';
        return;
      }
      $('#attachText').text(f.name);
      $('.attach').addClass('has-file');
      $('#attachClear').prop('hidden', false);
    });
    $('#attachClear').on('click', function (e) {
      e.preventDefault();
      $('#cFile').val('');
      $('#attachText').html(defaultAttach);
      $('.attach').removeClass('has-file');
      $(this).prop('hidden', true);
    });

    /* clear errors as fields are fixed */
    $form.on('input change', '.is-invalid', function () {
      var v = $.trim($(this).val());
      var ok = this.type === 'email' ? EMAIL_RE.test(v) : (this.id === 'cMessage' ? v.length >= 10 : v !== '');
      if (ok) setError($(this), false);
    });

    $form.on('submit', function (e) {
      e.preventDefault();
      var ok = true;
      ok = setError($('#cName'), $.trim($('#cName').val()) === '') && ok;
      ok = setError($('#cEmail'), !EMAIL_RE.test($.trim($('#cEmail').val()))) && ok;
      if ($('#cTopic').val() === 'order') ok = setError($('#cOrder'), $.trim($('#cOrder').val()) === '') && ok;
      ok = setError($('#cMessage'), $.trim($('#cMessage').val()).length < 10) && ok;
      if (!ok) { $form.find('.is-invalid').first().trigger('focus'); return; }

      var $btn = $('#msgBtn');
      $btn.prop('disabled', true).data('label', $btn.html())
          .html('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>Sending');

      function done() {
        $('#doneName').text($.trim($('#cName').val()).split(' ')[0]);
        $('#doneEmail').text($.trim($('#cEmail').val()));
        $('#contactFormPanel').prop('hidden', true);
        $('#contactDone').prop('hidden', false);
        var top = $('#contactForm').offset().top - ($('#mainNav').outerHeight() || 70) - 16;
        window.scrollTo({ top: top, behavior: 'smooth' });
      }
      function reset() { $btn.prop('disabled', false).html($btn.data('label')); }

      $('#msgErrorRow').removeClass('has-error');
      if (!$form.attr('action')) { setTimeout(function () { done(); reset(); }, 1000); return; }

      $.ajax({ url: $form.attr('action'), method: 'POST', data: $form.serialize(), dataType: 'json' })
        .done(function () { done(); })
        .fail(function (xhr) {
          var errors = (xhr.responseJSON && xhr.responseJSON.errors) || {};
          var fields = { name: '#cName', email: '#cEmail', phone: '#cPhone', order_number: '#cOrder', message: '#cMessage', company: '#cCompany' };
          var shown = false;
          $.each(errors, function (key, list) {
            if (!fields[key]) return;
            var $el = $(fields[key]);
            setError($el, true);
            $el.closest('.field').find('.field-error').first().text(list[0]);
            shown = true;
          });
          var text = xhr.status === 429 ? 'You have sent several messages in a short time. Please wait a few minutes and try again.'
            : (errors.website || errors.topic || [])[0] || (shown ? '' : 'Your message could not be sent. Please try again, or email us.');
          if (text) $('#msgError').text(text).closest('.field').addClass('has-error');
          $form.find('.is-invalid').first().trigger('focus');
        })
        .always(reset);
    });

    $('#sendAnother').on('click', function () {
      $form[0].reset();
      $('#attachClear').trigger('click');
      $('#charCount').text('0 / 1000');
      topicFields();
      $('#contactDone').prop('hidden', true);
      $('#contactFormPanel').prop('hidden', false);
      $('#cName').trigger('focus');
    });

    /* office open / closed, using New York time */
    function officeStatus() {
      var parts = new Intl.DateTimeFormat('en-US', { timeZone: 'America/New_York', weekday: 'short', hour: 'numeric', hour12: false }).formatToParts(new Date());
      var day = parts.find(function (p) { return p.type === 'weekday'; }).value;
      var hour = parseInt(parts.find(function (p) { return p.type === 'hour'; }).value, 10) % 24;
      var open = (['Mon', 'Tue', 'Wed', 'Thu', 'Fri'].indexOf(day) > -1 && hour >= 9 && hour < 18) || (day === 'Sat' && hour >= 10 && hour < 14);
      $('#officeStatus').toggleClass('is-open', open)
        .html('<span class="dot"></span>' + (open ? 'The office is open now.' : 'The office is closed now. Online support is still available.'));
    }

    /* local time at each office */
    function clocks() {
      $('.local-time').each(function () {
        var t = new Date().toLocaleTimeString('en-US', { timeZone: $(this).data('tz'), hour: 'numeric', minute: '2-digit' });
        $(this).html('<i class="fa-regular fa-clock"></i>' + t);
      });
    }
    officeStatus(); clocks();
    setInterval(function () { officeStatus(); clocks(); }, 30000);
  });
})(jQuery);
