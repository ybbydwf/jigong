<?php
/**
 * 主题接口：切换网页端主题
 */
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';
require __DIR__ . '/../inc/schema.php';
require __DIR__ . '/../inc/theme.php';

require_login_api();
ensure_schema();

$input = request_input();
$action = isset($_GET['action']) ? $_GET['action'] : (isset($input['action']) ? $input['action'] : '');

if ($action === 'activate') {
    $slug = isset($input['slug']) ? trim((string)$input['slug']) : '';
    if (!theme_exists($slug)) {
        json_out(1, '主题不存在或已被删除');
    }
    theme_set_active($slug);
    $meta = theme_meta($slug);
    $name = isset($meta['name']) && $meta['name'] !== '' ? (string)$meta['name'] : $slug;
    json_out(0, '已切换到「' . $name . '」', array('slug' => $slug));
}

json_out(1, '未知操作');
