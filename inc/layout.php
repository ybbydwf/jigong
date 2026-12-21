<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/theme.php';

/**
 * 输出页面头部（PC 工作台外壳）
 * $opt: title 页面标题 | back 返回地址 | css 额外样式 | body 额外 class
 *       nav/navActive 兼容旧参数 | page 页面标识（用于侧栏高亮）
 *       right 顶部操作区 HTML | bare 使用简洁外壳（免登录页面）
 */
function page_head($opt = array())
{
    $title = isset($opt['title']) ? $opt['title'] : SITE_NAME;
    if ($title === '') { $title = '详情'; }
    $page  = isset($opt['page']) ? $opt['page'] : '';
    $back  = isset($opt['back']) ? $opt['back'] : '';
    $backAuto = false;
    if ($back === 'auto') {
        $backAuto = true;
        $back = isset($opt['backUrl']) ? $opt['backUrl'] : 'index.php';
    }
    $body  = isset($opt['body']) ? $opt['body'] : '';
    $css   = isset($opt['css']) ? $opt['css'] : array();
    $right = isset($opt['right']) ? $opt['right'] : '';

    // 免登录报名页使用简洁外壳
    $bare = !empty($opt['bare']) || $page === 'memberJoin';
    $GLOBALS['jigong_bare_page'] = $bare;

    // 页面标识 -> 侧栏菜单高亮
    $navMap = array(
        'home' => 'home',
        'record' => 'record',
        'payment' => 'payment',
        'reconcile' => 'reconcile', 'reconcileDetail' => 'reconcile',
        'flow' => 'flow', 'flowDetail' => 'flow',
        'calendar' => 'calendar',
        'attendance' => 'attendance',
        'project' => 'project', 'projectDetail' => 'project',
        'members' => 'members', 'memberEdit' => 'members',
        'wage' => 'wage', 'wageSetting' => 'wage',
        'share' => 'share',
        'theme' => 'theme',
        'message' => 'message',
        'mine' => 'mine', 'profileEdit' => 'mine'
    );
    $active = isset($navMap[$page]) ? $navMap[$page] : '';

    $user = current_user();
    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#111827">
<title><?php echo h($title); ?> · <?php echo h(SITE_NAME); ?></title>
<link rel="stylesheet" href="css/base.css?v=3">
<link rel="stylesheet" href="css/pages.css?v=73">
<?php foreach ($css as $c): ?>
<link rel="stylesheet" href="css/<?php echo h($c); ?>">
<?php endforeach; ?>
<?php // 主题样式放在最后，仅覆盖外观，不影响任何功能 ?>
<link rel="stylesheet" href="<?php echo h(theme_css_url()); ?>">
</head>
<body class="<?php echo h($body); ?>" data-page="<?php echo h($page); ?>">
<?php if (!$bare): ?>
<div class="app-shell">
  <aside class="sidebar" id="appSidebar">
    <a class="brand" href="index.php" aria-label="返回首页">
      <span class="brand-mark">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 18V10M10 18V5M15 18v-6M20 18V8"/></svg>
      </span>
      <span class="brand-copy"><strong>记工</strong><small>工地管理工作台</small></span>
    </a>

    <nav class="side-nav" aria-label="主导航">
      <p class="side-caption">工作台</p>
      <?php echo side_item('home', '首页', 'index.php', 'home', $active); ?>
      <?php echo side_item('record', '记一笔', 'record.php', 'pen', $active); ?>
      <?php echo side_item('payment', '付款', 'payment.php', 'wallet', $active); ?>
      <?php echo side_item('reconcile', '对账', 'reconcile.php', 'chart', $active); ?>

      <p class="side-caption">数据查询</p>
      <?php echo side_item('flow', '流水', 'flow.php', 'list', $active); ?>
      <?php echo side_item('calendar', '日历', 'calendar.php', 'calendar', $active); ?>
      <?php echo side_item('attendance', '考勤表', 'attendance.php', 'grid', $active); ?>

      <p class="side-caption">基础管理</p>
      <?php echo side_item('project', '项目管理', 'project.php', 'folder', $active); ?>
      <?php echo side_item('members', '成员管理', 'members.php', 'users', $active); ?>
      <?php echo side_item('archive', '归档人员', 'archive.php', 'users', $active); ?>
      <?php echo side_item('wage', '工资管理', 'wage.php', 'coin', $active); ?>
      <?php echo side_item('share', '共享管理', 'share.php', 'link', $active); ?>
      <?php echo side_item('theme', '主题设置', 'theme.php', 'palette', $active); ?>

      <p class="side-caption">账户</p>
      <?php echo side_item('message', '消息中心', 'message.php', 'bell', $active); ?>
      <?php echo side_item('mine', '个人中心', 'mine.php', 'user', $active); ?>
    </nav>

    <div class="side-foot"><span class="live-dot"></span>数据实时同步</div>
  </aside>

  <div class="app-body">
    <header class="topbar">
      <div class="topbar-left">
        <button class="side-toggle" type="button" id="sideToggle" aria-label="收起或展开导航" title="收起或展开导航">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <div class="crumb"><span>工作台</span><i>/</i><strong><?php echo h($title); ?></strong></div>
      </div>
      <div class="topbar-right">
        <?php if ($back): ?>
        <a class="top-back" href="<?php echo h($back); ?>"<?php echo $backAuto ? ' onclick="return goBack(this.getAttribute(\'href\'))"' : ''; ?>>返回</a>
        <?php endif; ?>
        <?php if ($right !== ''): ?><div class="top-actions"><?php echo $right; ?></div><?php endif; ?>
        <?php if ($user): ?>
        <a class="user-chip" href="mine.php" title="个人中心">
          <span class="user-avatar"><img src="<?php echo h(avatar_src(isset($user['avatar']) ? $user['avatar'] : '')); ?>" alt=""></span>
          <span class="user-name"><?php echo h($user['username']); ?></span>
        </a>
        <?php else: ?>
        <a class="btn btn-sm btn-primary" href="login.php">登录</a>
        <?php endif; ?>
      </div>
    </header>
    <main class="page">
<?php else: ?>
<div class="bare-shell">
  <header class="bare-top">
    <a class="brand-mark" href="login.php" aria-label="记工">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 18V10M10 18V5M15 18v-6M20 18V8"/></svg>
    </a>
    <span><?php echo h($title); ?></span>
  </header>
  <main class="page bare-page">
<?php endif; ?>
<?php
}

/** 底部公共弹窗 + 脚本 */
function page_end($opt = array())
{
    $bare = !empty($GLOBALS['jigong_bare_page']);
    $js = isset($opt['js']) ? $opt['js'] : array();
    ?>
    </main>
<?php if ($bare): ?>
</div>
<?php else: ?>
  </div>
</div>
<?php endif; ?>

<!-- 自定义确认弹窗 -->
<div class="mask" id="confirmMask">
  <div class="dialog" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
    <div class="dialog-title" id="confirmTitle">提示</div>
    <div class="dialog-text" id="confirmText"></div>
    <div class="dialog-actions">
      <button class="dlg-btn" type="button" id="confirmCancel">取消</button>
      <button class="dlg-btn primary" type="button" id="confirmOk">确定</button>
    </div>
  </div>
</div>

<!-- 轻提示 -->
<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script src="js/common.js?v=3"></script>
<?php foreach ($js as $j): ?>
<script src="js/<?php echo h($j); ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

/** 侧栏单项 */
function side_item($key, $label, $url, $icon, $active)
{
    $class = 'side-item' . ($active === $key ? ' active' : '');
    return '<a class="' . $class . '" href="' . h($url) . '">' . side_icon($icon) . '<span>' . h($label) . '</span></a>';
}

/** 侧栏图标 */
function side_icon($name)
{
    $paths = array(
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9.5V21h13V9.5"/>',
        'pen' => '<path d="m4 20 4.5-1 10-10-3.5-3.5-10 10L4 20z"/><path d="m13.5 6.5 3.5 3.5"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1"/>',
        'chart' => '<path d="M4 20V11M10 20V5M16 20v-7"/><path d="M2 20h20"/>',
        'list' => '<path d="M8 6h12M8 12h12M8 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'grid' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 10v10"/>',
        'folder' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-5 6-5s6 1.7 6 5"/><path d="M16 5.5a3 3 0 0 1 0 5.5M18 15c2 .8 3 2.2 3 5"/>',
        'coin' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 8 3.5 4 3.5-4M8.5 13h7M8.5 16h7"/>',
        'link' => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.2 10.8 7.6-3.6M8.2 13.2l7.6 3.6"/>',
        'palette' => '<path d="M12 3a9 9 0 1 0 0 18h1.5a2 2 0 0 0 0-4H13a2 2 0 0 1 0-4h4a4 4 0 0 0 4-4c0-3.3-4-6-9-6z"/><circle cx="8" cy="9" r="1"/><circle cx="12" cy="7" r="1"/><circle cx="16" cy="9" r="1"/>',
        'bell' => '<path d="M18 15V10a6 6 0 0 0-12 0v5l-2 3h16l-2-3z"/><path d="M10 21h4"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>'
    );
    $path = isset($paths[$name]) ? $paths[$name] : $paths['home'];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}
