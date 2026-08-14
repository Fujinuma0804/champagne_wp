(function ($) {
  'use strict';

  function bindImageField($field) {
    var frame;
    var $input = $field.find('input[type="hidden"]');
    var $preview = $field.find('.bottle-lp-image-preview');
    var $remove = $field.find('.bottle-lp-remove-image');

    $field.on('click', '.bottle-lp-upload-image', function (e) {
      e.preventDefault();

      if (frame) {
        frame.open();
        return;
      }

      frame = wp.media({
        title: '画像を選択',
        button: { text: 'この画像を使う' },
        multiple: false,
      });

      frame.on('select', function () {
        var attachment = frame.state().get('selection').first().toJSON();
        var url = (attachment.sizes && attachment.sizes.medium)
          ? attachment.sizes.medium.url
          : attachment.url;

        $input.val(attachment.id);
        $preview.html('<img src="' + url + '" alt="">');
        $remove.show();
      });

      frame.open();
    });

    $field.on('click', '.bottle-lp-remove-image', function (e) {
      e.preventDefault();
      $input.val('');
      $preview.empty();
      $remove.hide();
    });
  }

  $(function () {
    $('.bottle-lp-image-field').each(function () {
      bindImageField($(this));
    });
  });
})(jQuery);
