/**
 * Product Commerce gallery — Media Library picker (images only).
 */
(function ($) {
  'use strict';

  function i18n(key, fallback) {
    return (window.soulProductGallery && soulProductGallery[key]) || fallback;
  }

  function readIds($input) {
    var raw = ($input.val() || '').trim();
    if (!raw) return [];
    return raw
      .split(',')
      .map(function (v) {
        return parseInt(v, 10);
      })
      .filter(function (n) {
        return n > 0;
      });
  }

  function writeIds($input, ids) {
    var uniq = [];
    ids.forEach(function (id) {
      if (uniq.indexOf(id) === -1) uniq.push(id);
    });
    $input.val(uniq.join(','));
  }

  function ensureList($list) {
    $list.find('.soul-product-gallery__empty').remove();
  }

  function maybeEmpty($list) {
    if ($list.children('li[data-id]').length === 0) {
      $list.html(
        '<li class="soul-product-gallery__empty description">' +
          i18n('empty', 'Chưa có ảnh phụ. Featured Image vẫn là ảnh chính trên PDP.') +
          '</li>'
      );
    }
  }

  function thumbUrl(att) {
    if (att.sizes) {
      if (att.sizes.thumbnail && att.sizes.thumbnail.url) return att.sizes.thumbnail.url;
      if (att.sizes.medium && att.sizes.medium.url) return att.sizes.medium.url;
    }
    return att.url || '';
  }

  function addThumb($list, att) {
    ensureList($list);
    if ($list.find('li[data-id="' + att.id + '"]').length) return;
    var src = thumbUrl(att);
    if (!src) return;
    var $li = $('<li/>', {
      class: 'soul-product-gallery__item',
      'data-id': String(att.id),
    });
    $li.append(
      $('<img/>', {
        src: src,
        alt: '',
        width: 80,
        height: 80,
        loading: 'lazy',
      })
    );
    $li.append(
      $('<button/>', {
        type: 'button',
        class: 'button-link-delete soul-product-gallery__remove',
        'data-soul-product-gallery-remove': '',
        'aria-label': i18n('remove', 'Gỡ'),
        text: '×',
      })
    );
    $list.append($li);
  }

  $(function () {
    var $wrap = $('[data-soul-product-gallery]');
    if (!$wrap.length) return;

    var $input = $('#soul_gallery_ids');
    var $list = $('[data-soul-product-gallery-list]');
    var $btn = $('[data-soul-product-gallery-add]');
    if (!$input.length || !$list.length || !$btn.length) return;
    if (typeof wp === 'undefined' || !wp.media) return;

    var frame;
    $btn.on('click', function (e) {
      e.preventDefault();
      if (frame) {
        frame.open();
        return;
      }
      frame = wp.media({
        title: i18n('title', 'Chọn ảnh gallery sản phẩm'),
        button: { text: i18n('button', 'Thêm vào gallery') },
        library: { type: 'image' },
        multiple: true,
      });
      frame.on('select', function () {
        var selection = frame.state().get('selection');
        var ids = readIds($input);
        selection.each(function (att) {
          var j = att.toJSON();
          if (!j || !j.id) return;
          if (ids.indexOf(j.id) !== -1) return;
          ids.push(j.id);
          addThumb($list, j);
        });
        writeIds($input, ids);
      });
      frame.open();
    });

    $list.on('click', '[data-soul-product-gallery-remove]', function (e) {
      e.preventDefault();
      var $li = $(this).closest('li[data-id]');
      var id = parseInt($li.attr('data-id'), 10);
      $li.remove();
      writeIds(
        $input,
        readIds($input).filter(function (n) {
          return n !== id;
        })
      );
      maybeEmpty($list);
    });
  });
})(jQuery);
