<?php
/*
 * Plugin Name: LX Random Image Plugin
 * Description: 支持上传或选择多张图片，后台显示图片列表，并提供随机图片 Shortcode。
 * Version: 1.0
 * Author:            crayonxiaoxin
 * Author URI:        https://rmb.ee/about
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Plugin URI: https://github.com/crayonxiaoxin/wp-random-image-plugin
 */

add_action('admin_menu', 'lx_random_image_add_admin_menu');
add_action('admin_enqueue_scripts', 'lx_random_image_enqueue_scripts');

function lx_random_image_add_admin_menu()
{
    add_menu_page('随机图片插件', '随机图片', 'manage_options', 'lx_random_image_plugin', 'lx_random_image_admin_page');
}

function lx_random_image_enqueue_scripts($hook)
{
    if ($hook != 'toplevel_page_lx_random_image_plugin') return;
    wp_enqueue_media();
    wp_enqueue_script('lx_random_image_admin_js', plugin_dir_url(__FILE__) . 'assets/wp-lx-random-image-plugin.js', ['jquery'], '1.0.2', true);
}

function lx_random_image_admin_page() {
    $image_ids = get_option('lx_random_image_ids', []);
    echo '<div class="wrap"><h1>图片列表</h1>';
    echo '<button id="lx_random_image_add" class="button" style="margin: 10px 0;">添加图片</button>';

    // 瀑布流容器
    echo '<div id="lx_random_image_grid" style="display: flex; flex-wrap: wrap; gap: 10px;">';
    foreach ($image_ids as $id) {
        $url = wp_get_attachment_url($id);
        echo "<div class='image-item' data-id='$id' style='position: relative; width: 150px;'>
                <img src='$url' style='width: 100%; height: auto; display: block; border: 1px solid #ccc;'>
                <button class='delete-image' style='position: absolute; top: 5px; right: 5px; background: red; color: white; border: none; padding: 2px 6px; cursor: pointer;'>×</button>
              </div>";
    }
    echo '</div>';
}


add_action('wp_ajax_lx_random_image_save', function () {
    $ids = isset($_POST['ids']) ? $_POST['ids'] : [];

    if (is_string($ids)) {
        if (strpos($ids, '[') === 0) {
            $ids = json_decode($ids, true);
        } else {
            $ids = explode(',', $ids);
        }
    }

    if (!is_array($ids)) {
        wp_send_json_error(['message' => '图片 ID 格式错误']);
        return;
    }

    $image_ids = get_option('lx_random_image_ids', []);
    $urls = [];

    foreach ($ids as $id) {
        $id = intval($id);
        if (!in_array($id, $image_ids)) {
            $image_ids[] = $id;
        }
        $urls[] = wp_get_attachment_url($id);
    }

    update_option('lx_random_image_ids', $image_ids);
    wp_send_json_success(['urls' => $urls]);
});

add_action('wp_ajax_lx_random_image_delete', function() {
    $id = intval($_POST['id']);
    $image_ids = get_option('lx_random_image_ids', []);
    $image_ids = array_filter($image_ids, fn($img_id) => $img_id !== $id);
    update_option('lx_random_image_ids', $image_ids);
    wp_send_json_success();
});

function lx_random_image_get_url()
{
    $image_ids = get_option('lx_random_image_ids', []);
    if (empty($image_ids)) return '';

    // 最多尝试 N 次，避免死循环
    $max_attempts = count($image_ids);
    $attempt = 0;

    while ($attempt < $max_attempts) {
        $random_id = $image_ids[array_rand($image_ids)];
        $url = wp_get_attachment_url($random_id);

        if (!empty($url)) {
            return $url;
        }

        $attempt++;
    }

    // 如果所有图片都无效
    return '';
}

add_shortcode('lx_random_image', function () {
    $url = lx_random_image_get_url();
    return $url ? "<img src='$url' alt='随机图片'>" : '没有图片可显示';
});
