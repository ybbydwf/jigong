<?php
/**
 * 注册入口统一跳转到落地页的注册弹窗
 * 保留本文件以兼容旧链接与站内引用。
 */
require_once __DIR__ . '/inc/auth.php';

if (current_uid()) {
    header('Location: index.php');
    exit;
}
header('Location: login.php?auth=register');
exit;
