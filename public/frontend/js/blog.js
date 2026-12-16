/* =============================================================
   Burok Translation — Blog (blog.html, blog-detail.html)
   Listing: topic filter, search, pagination, newsletter.
   Article: reading progress, table of contents, share, comments.
============================================================= */
(function ($) {
  'use strict';

  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  function navH() { return ($('#mainNav').outerHeight() || 70); }

  $(function () {

    /* =================== LISTING =================== */
    var $grid = $('#postGrid');
    if ($grid.length) {
      var PER_PAGE = 6;
      var $posts = $grid.children('.post-card');
      var st = { filter: 'all', q: '', page: 1 };

      function render(scroll) {
        var list = $posts.filter(function () {
          var $p = $(this);
          if (st.filter !== 'all' && $p.data('cat') !== st.filter) return false;
          return !st.q || $p.text().toLowerCase().indexOf(st.q) > -1;
        });
        var pages = Math.max(1, Math.ceil(list.length / PER_PAGE));
        st.page = Math.min(st.page, pages);
        $posts.addClass('d-none');
        list.slice((st.page - 1) * PER_PAGE, st.page * PER_PAGE).removeClass('d-none');
        $('#postEmpty').toggle(list.length === 0);

        // pager
        var $pager = $('#pager').empty();
        if (pages > 1) {
          $pager.append('<button type="button" class="pg-btn" data-page="' + (st.page - 1) + '"' + (st.page === 1 ? ' disabled' : '') + ' aria-label="Previous page"><i class="fa-solid fa-chevron-left"></i></button>');
          for (var i = 1; i <= pages; i++) {
            $pager.append('<button type="button" class="pg-btn' + (i === st.page ? ' active" aria-current="page"' : '"') + ' data-page="' + i + '">' + i + '</button>');
          }
          $pager.append('<button type="button" class="pg-btn" data-page="' + (st.page + 1) + '"' + (st.page === pages ? ' disabled' : '') + ' aria-label="Next page"><i class="fa-solid fa-chevron-right"></i></button>');
        }
        if (scroll) window.scrollTo({ top: $('#posts').offset().top - navH() - 10, behavior: 'smooth' });
      }

      $('.rv-filter').on('click', function () {
        $('.rv-filter').removeClass('active').attr('aria-pressed', 'false');
        $(this).addClass('active').attr('aria-pressed', 'true');
        st.filter = $(this).data('filter'); st.page = 1; render(false);
      });
      var t;
      $('#postSearch').on('input', function () {
        var v = $.trim(this.value).toLowerCase();
        clearTimeout(t);
        t = setTimeout(function () {
          st.q = v; st.page = 1; render(false);
          $('.featured-post-section').toggle(!v);   // hide the pick while searching
        }, 150);
      }).on('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); window.scrollTo({ top: $('#posts').offset().top - navH() - 10, behavior: 'smooth' }); }
      });
      $('#pager').on('click', '.pg-btn:not([disabled])', function () {
        st.page = parseInt($(this).data('page'), 10); render(true);
      });
      render(false);

      $('#blogNewsForm').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this), $input = $('#blogNewsEmail'), $msg = $('#blogNewsMsg'), $btn = $form.find('[type="submit"]');
        var v = $.trim($input.val()), ok = EMAIL_RE.test(v);
        $input.toggleClass('is-invalid', !ok);
        if (!ok || !$form.attr('action')) { // invalid, or the static design page (no endpoint)
          $msg.toggleClass('ok', ok).toggleClass('err', !ok)
            .text(ok ? 'Subscribed. Check your inbox to confirm.' : 'Enter a valid email, like name@example.com.');
          if (ok) $input.val('');
          return;
        }
        $btn.prop('disabled', true);
        $.ajax({ url: $form.attr('action'), method: 'POST', data: $form.serialize(), dataType: 'json' })
          .done(function (res) {
            $msg.removeClass('err').addClass('ok').text(res.message || 'Subscribed.');
            $input.val('');
          })
          .fail(function (xhr) {
            var errors = xhr.responseJSON && xhr.responseJSON.errors;
            var text = errors ? (errors.email || errors.website || [])[0] : null;
            if (xhr.status === 429) text = 'Too many attempts. Please try again in a minute.';
            $input.toggleClass('is-invalid', xhr.status === 422);
            $msg.removeClass('ok').addClass('err').text(text || 'Something went wrong. Please try again.');
          })
          .always(function () { $btn.prop('disabled', false); });
      });
    }

    /* =================== ARTICLE =================== */
    var $article = $('#articleBody');
    if (!$article.length) return;

    /* reading progress */
    var bar = document.getElementById('readBar'), ticking = false;
    function progress() {
      ticking = false;
      var el = $article[0], r = el.getBoundingClientRect();
      var total = el.offsetHeight - window.innerHeight * 0.6;
      var done = Math.min(1, Math.max(0, (navH() - r.top) / Math.max(1, total)));
      bar.style.transform = 'scaleX(' + done + ')';
      spy();
    }
    $(window).on('scroll resize', function () { if (!ticking) { ticking = true; requestAnimationFrame(progress); } });

    /* table of contents, built from the article's h2 headings */
    var $heads = $article.find('h2[id]');
    $('[data-toc]').each(function () {
      var $ol = $(this);
      $heads.each(function () {
        $ol.append('<li><a href="#' + this.id + '">' + $(this).text() + '</a></li>');
      });
    });
    $('[data-toc]').on('click', 'a', function (e) {
      e.preventDefault();
      var $t = $($(this).attr('href'));
      window.scrollTo({ top: $t.offset().top - navH() - 20, behavior: 'smooth' });
      $(this).closest('details').removeAttr('open');
      history.replaceState(null, '', $(this).attr('href'));
    });
    function spy() {
      var y = navH() + 60, current = null;
      $heads.each(function () { if (this.getBoundingClientRect().top <= y) current = this.id; });
      $('[data-toc] a').removeClass('active');
      if (current) $('[data-toc] a[href="#' + current + '"]').addClass('active');
    }
    progress();

    /* share */
    var url = encodeURIComponent(window.location.href.split('#')[0]);
    var title = encodeURIComponent(document.title);
    var SHARE = {
      facebook: 'https://www.facebook.com/sharer/sharer.php?u=' + url,
      x: 'https://twitter.com/intent/tweet?url=' + url + '&text=' + title,
      linkedin: 'https://www.linkedin.com/sharing/share-offsite/?url=' + url,
      whatsapp: 'https://wa.me/?text=' + title + '%20' + url
    };
    $('[data-share]').each(function () {
      $(this).attr({ href: SHARE[$(this).data('share')], target: '_blank', rel: 'noopener' });
    });

    var toastTimer;
    function toast(msg) {
      $('#copyToast span').text(msg);
      $('#copyToast').addClass('show');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(function () { $('#copyToast').removeClass('show'); }, 2200);
    }
    $('.copy-link').on('click', function () {
      var link = window.location.href.split('#')[0];
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(link).then(function () { toast('Link copied'); }, function () { toast('Copy failed. Copy the address bar instead.'); });
      } else {
        var $tmp = $('<input>').val(link).appendTo('body').trigger('select');
        try { document.execCommand('copy'); toast('Link copied'); } catch (err) { toast('Copy failed. Copy the address bar instead.'); }
        $tmp.remove();
      }
    });

    /* was this helpful */
    $('#helpfulBox').on('click', '[data-helpful]', function () {
      var yes = $(this).data('helpful') === 'yes';
      $('#helpfulBox').html('<span class="helpful-thanks"><i class="fa-solid fa-circle-check"></i>' +
        (yes ? 'Thanks for letting us know.' : 'Thanks. <a href="/contact">Tell us what was missing</a> and we\'ll improve this guide.') + '</span>');
    });

    /* comments (shown straight away here; send to your server for moderation) */
    function setError($el, bad) { $el.toggleClass('is-invalid', bad).closest('.field').toggleClass('has-error', bad); return !bad; }
    $('#commentForm').on('input', '.is-invalid', function () { if ($.trim(this.value)) setError($(this), false); });
    $('#commentForm').on('submit', function (e) {
      e.preventDefault();
      var name = $.trim($('#cmName').val()), email = $.trim($('#cmEmail').val()), text = $.trim($('#cmText').val());
      var ok = setError($('#cmName'), !name);
      ok = setError($('#cmEmail'), !EMAIL_RE.test(email)) && ok;
      ok = setError($('#cmText'), text.length < 5) && ok;
      if (!ok) return;
      var initials = name.split(/\s+/).map(function (w) { return w.charAt(0); }).join('').slice(0, 2).toUpperCase();
      var $li = $('<li class="comment is-new"><span class="rv-initials" aria-hidden="true"></span><div class="comment-body"><div class="comment-head"><strong></strong><time>Just now</time><span class="pending">Awaiting approval</span></div><p></p></div></li>');
      $li.find('.rv-initials').text(initials);
      $li.find('strong').text(name);
      $li.find('p').text(text);
      $('#commentList').append($li);
      $('#commentCount').text($('#commentList > li').length);
      this.reset();
      toast('Comment posted');
    });
  });
})(jQuery);
