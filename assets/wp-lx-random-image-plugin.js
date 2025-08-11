jQuery(document).ready(function ($) {
    $('#lx_random_image_add').click(function (e) {
        e.preventDefault();

        const frame = wp.media({
            title: '选择图片',
            library: { type: 'image' },
            multiple: true,
            button: { text: '添加选中的图片' }
        });

        frame.on('select', function () {
            const selection = frame.state().get('selection');
            const imageIds = [];

            selection.each(function (attachment) {
                imageIds.push(attachment.id);
            });

            $.ajax({
                url: ajaxurl,
                method: 'POST',
                data: {
                    action: 'lx_random_image_save',
                    ids: imageIds.join(','),
                },
                traditional: true,
                success: function (response) {
                    console.log(response)
                    if (response.success) {
                        response.data.urls.forEach(function (url, index) {
                            const id = imageIds[index];
                            const html = `
        <div class="image-item" data-id="${id}" style="position: relative; width: 150px;">
            <img src="${url}" style="width: 100%; height: auto; display: block; border: 1px solid #ccc;">
            <button class="delete-image" style="position: absolute; top: 5px; right: 5px; background: red; color: white; border: none; padding: 2px 6px; cursor: pointer;">×</button>
        </div>
    `;
                            $('#lx_random_image_grid').append(html);
                        });
                    } else {
                        alert('保存失败：' + response.data.message);
                    }
                }
            });
        });

        frame.open();
    });

    // 删除图片
    $('#lx_random_image_grid').on('click', '.delete-image', function () {
        const item = $(this).closest('.image-item');
        const id = item.data('id');

        $.post(ajaxurl, {
            action: 'lx_random_image_delete',
            id: id
        }, function (response) {
            if (response.success) {
                item.fadeOut(300, function () {
                    $(this).remove();
                });
            } else {
                alert('删除失败');
            }
        });
    });
});
