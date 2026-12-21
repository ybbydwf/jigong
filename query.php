<?php
/**
 * 考勤自助查询（免登录 · H5）
 * 手机号 + 身份证后六位验证，查询本人考勤 / 工资 / 付款
 */
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/schema.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ensure_schema();

$version = '1';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
<meta name="format-detection" content="telephone=no">
<meta name="theme-color" content="#2f6be6">
<title>考勤查询 · <?php echo h(SITE_NAME); ?></title>
<link rel="stylesheet" href="css/query.css?v=<?php echo $version; ?>">
</head>
<body>

<!-- ============ 视图一：手机号验证 ============ -->
<section class="q-view" id="viewLogin">
  <div class="q-hero">
    <div class="q-logo">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 18V10M10 18V5M15 18v-6M20 18V8"/></svg>
    </div>
    <h1>考勤查询</h1>
    <p>输入手机号即可查询本人的考勤与工资</p>
  </div>

  <div class="q-card">
    <label class="q-field">
      <span class="q-field-label">手机号</span>
      <input type="tel" id="phoneInput" inputmode="numeric" maxlength="11"
             autocomplete="tel" placeholder="请输入 11 位手机号">
    </label>
    <button class="q-btn q-btn-primary q-btn-block" type="button" id="btnQuery">查询</button>
    <p class="q-hint">查询时需验证密码，密码为<strong>身份证后六位</strong></p>
  </div>

  <p class="q-foot">查不到记录？请联系班组长核对手机号与身份证信息</p>
</section>

<!-- ============ 视图二：考勤结果 ============ -->
<section class="q-view" id="viewResult" hidden>
  <header class="q-topbar">
    <div class="q-topbar-main">
      <div class="q-user" id="userName">—</div>
      <div class="q-user-sub" id="userPhone"></div>
    </div>
    <button class="q-topbar-btn" type="button" id="btnLogout">退出</button>
  </header>

  <!-- 筛选：项目 + 日期区间 -->
  <div class="q-card q-filter">
    <div class="q-filter-row">
      <span class="q-filter-label">项目</span>
      <select id="projectSel" class="q-select"></select>
    </div>
    <div class="q-filter-row">
      <span class="q-filter-label">日期</span>
      <div class="q-dates">
        <input type="date" id="startInput" class="q-date">
        <span class="q-date-sep">至</span>
        <input type="date" id="endInput" class="q-date">
      </div>
    </div>
    <div class="q-quick" id="quickBar">
      <button type="button" class="q-chip" data-range="month">本月</button>
      <button type="button" class="q-chip" data-range="last">上月</button>
      <button type="button" class="q-chip" data-range="30">近 30 天</button>
      <button type="button" class="q-chip" data-range="all">全部</button>
    </div>
    <button class="q-btn q-btn-primary q-btn-block" type="button" id="btnSearch">查询</button>
  </div>

  <!-- 汇总 -->
  <div class="q-summary" id="summaryBox"></div>

  <!-- 考勤明细 -->
  <div class="q-section-head">
    <span>考勤明细</span>
    <em id="listCount"></em>
  </div>
  <div id="attList"></div>

  <!-- 付款记录 -->
  <div class="q-section-head">
    <span>付款记录</span>
    <em id="payCount"></em>
  </div>
  <div id="payList"></div>

  <p class="q-foot">数据以班组长记录为准，如有疑问请联系班组长核对</p>
</section>

<!-- ============ 密码弹窗 ============ -->
<div class="q-mask" id="pwdMask">
  <div class="q-dialog" role="dialog" aria-modal="true" aria-labelledby="pwdTitle">
    <div class="q-dialog-title" id="pwdTitle">身份验证</div>
    <div class="q-dialog-text">
      密码为<strong>身份证后六位</strong>
      <span class="q-dialog-sub">（身份证最后一位是 X 时，请输入大写 X）</span>
    </div>
    <div class="q-dialog-phone" id="pwdPhone"></div>
    <input type="password" id="pwdInput" class="q-input" inputmode="text" maxlength="6"
           autocomplete="off" placeholder="请输入身份证后六位">
    <div class="q-captcha" id="captchaBox" hidden>
      <input type="text" id="captchaInput" class="q-input" maxlength="4" autocomplete="off"
             placeholder="验证码" autocapitalize="characters">
      <img id="captchaImg" class="q-captcha-img" alt="点击刷新验证码">
    </div>
    <div class="q-dialog-err" id="pwdErr"></div>
    <div class="q-dialog-actions">
      <button class="q-dlg-btn" type="button" id="pwdCancel">取消</button>
      <button class="q-dlg-btn primary" type="button" id="pwdOk">验证并查询</button>
    </div>
  </div>
</div>

<div class="q-toast" id="toast"></div>

<script src="js/query.js?v=<?php echo $version; ?>"></script>
</body>
</html>
