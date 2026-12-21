<?php
/**
 * 网页端主题：themes/<slug>/ 目录换肤
 * 只输出额外的 theme.css，不改任何业务逻辑与页面结构。
 */
require_once __DIR__ . '/db.php';

/** 主题根目录 */
function theme_root()
{
    return __DIR__ . '/../themes';
}

/** 主题目录名白名单，避免路径穿越 */
function theme_slug_ok($slug)
{
    return (bool)preg_match('/^[a-z0-9_-]{1,32}$/', (string)$slug);
}

/** 主题是否存在（目录 + theme.css） */
function theme_exists($slug)
{
    if (!theme_slug_ok($slug)) { return false; }
    $dir = theme_root() . '/' . $slug;
    return is_dir($dir) && is_file($dir . '/theme.css');
}

/** 读取主题元信息 theme.json */
function theme_meta($slug)
{
    if (!theme_exists($slug)) { return array(); }
    $file = theme_root() . '/' . $slug . '/theme.json';
    if (!is_file($file)) { return array(); }
    $data = json_decode((string)@file_get_contents($file), true);
    return is_array($data) ? $data : array();
}

/** 主题预览图（可选） */
function theme_preview($slug)
{
    if (!theme_exists($slug)) { return ''; }
    $names = array('preview.png', 'preview.jpg', 'preview.jpeg', 'preview.webp', 'preview.svg');
    foreach ($names as $name) {
        if (is_file(theme_root() . '/' . $slug . '/' . $name)) {
            return 'themes/' . $slug . '/' . $name;
        }
    }
    return '';
}

/** 扫描 themes/ 下所有可用主题，按名称排序 */
function theme_list()
{
    $root = theme_root();
    if (!is_dir($root)) { return array(); }
    $out = array();
    $items = @scandir($root);
    if (!is_array($items)) { return $out; }
    foreach ($items as $slug) {
        if ($slug === '.' || $slug === '..' || !theme_exists($slug)) { continue; }
        $meta = theme_meta($slug);
        $colors = array();
        if (isset($meta['colors']) && is_array($meta['colors'])) {
            foreach (array_slice($meta['colors'], 0, 5) as $c) {
                if (is_string($c) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $c)) {
                    $colors[] = $c;
                }
            }
        }
        $out[] = array(
            'slug' => $slug,
            'name' => isset($meta['name']) && $meta['name'] !== '' ? (string)$meta['name'] : $slug,
            'description' => isset($meta['description']) ? (string)$meta['description'] : '',
            'version' => isset($meta['version']) ? (string)$meta['version'] : '',
            'colors' => $colors,
            'preview' => theme_preview($slug),
        );
    }
    usort($out, function ($a, $b) {
        return strcmp($a['name'], $b['name']);
    });
    return $out;
}

/** 当前生效主题（目录被删时自动回退） */
function theme_active()
{
    $slug = 'default';
    try {
        $stmt = db()->prepare("SELECT v FROM app_settings WHERE k = 'web_theme' LIMIT 1");
        $stmt->execute();
        $value = $stmt->fetchColumn();
        if (is_string($value) && theme_exists($value)) {
            $slug = $value;
        }
    } catch (Exception $e) {
        // 未安装或表不存在时使用默认主题
    }
    if (!theme_exists($slug)) {
        $list = theme_list();
        $slug = count($list) > 0 ? $list[0]['slug'] : 'default';
    }
    return $slug;
}

/** 保存当前主题 */
function theme_set_active($slug)
{
    if (!theme_exists($slug)) { return false; }
    $stmt = db()->prepare("REPLACE INTO app_settings (k, v) VALUES ('web_theme', :v)");
    $stmt->execute(array(':v' => $slug));
    return true;
}

/** 主题 CSS 地址（带修改时间做缓存版本） */
function theme_css_url()
{
    $slug = theme_active();
    $file = theme_root() . '/' . $slug . '/theme.css';
    $ver = @filemtime($file);
    return 'themes/' . $slug . '/theme.css?v=' . ($ver ? $ver : 1);
}
