<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/schema.php';
require_login();
ensure_schema();

$uid = current_uid();
$pdo = db();

// 项目
$stmt = $pdo->prepare('SELECT id, name FROM projects WHERE user_id = :uid ORDER BY sort_order ASC, id ASC');
$stmt->execute(array(':uid' => $uid));
$projects = $stmt->fetchAll();

// 每个项目的工钱（含其他费用）
$stmt = $pdo->prepare('SELECT r.project_id, COALESCE(SUM(r.total_amount), 0) AS earn
                       FROM work_records r
                       WHERE r.user_id = :uid
                       GROUP BY r.project_id');
$stmt->execute(array(':uid' => $uid));
$earnMap = array();
foreach ($stmt->fetchAll() as $row) {
    $earnMap[(int)$row['project_id']] = (float)$row['earn'];
}

// 每个项目的已付
$stmt = $pdo->prepare('SELECT project_id, COALESCE(SUM(amount), 0) AS paid FROM payments WHERE user_id = :uid GROUP BY project_id');
$stmt->execute(array(':uid' => $uid));
$paidMap = array();
foreach ($stmt->fetchAll() as $row) {
    $paidMap[(int)$row['project_id']] = (float)$row['paid'];
}

$projectData = array();
$sumEarn = 0;
$sumPaid = 0;
foreach ($projects as $p) {
    $pid = (int)$p['id'];
    $earn = isset($earnMap[$pid]) ? $earnMap[$pid] : 0;
    $paid = isset($paidMap[$pid]) ? $paidMap[$pid] : 0;
    $projectData[] = array(
        'id' => $pid, 'name' => $p['name'],
        'earn' => $earn, 'paid' => $paid
    );
    $sumEarn += $earn;
    $sumPaid += $paid;
}
$sumUnpaid = max(0, $sumEarn - $sumPaid);

$entries = array(
    array('name' => '记一笔', 'icon' => 'images/btn_homepage_jiyibi.png', 'url' => 'record.php'),
    array('name' => '付款', 'icon' => 'images/btn_homepage_fukuan.png', 'url' => 'payment.php'),
    array('name' => '对账', 'icon' => 'images/btn_homepage_duizhang.png', 'url' => 'reconcile.php'),
    array('name' => '日历', 'icon' => 'images/btn_homepage_rili.png', 'url' => 'calendar.php'),
    array('name' => '流水', 'icon' => 'images/btn_homepage_liushui.png', 'url' => 'flow.php'),
    array('name' => '项目管理', 'icon' => 'images/btn_homepage_xiangmuguanli.png', 'url' => 'project.php'),
    array('name' => '共享管理', 'icon' => 'images/btn_homepage_gongxiangguanli.png', 'url' => 'share.php'),
    array('name' => '考勤表', 'icon' => 'images/btn_homepage_kaoqin.png', 'url' => 'attendance.php'),
);

page_head(array('title' => '记工', 'nav' => true, 'navActive' => 'home', 'page' => 'home', 'body' => 'home-page'));
?>
<section class="ledger" aria-label="工钱总览">
  <header class="ledger-head">
    <p class="ledger-label">累计工钱</p>
    <p class="ledger-scope" id="ledgerScope"></p>
    <button type="button" class="ledger-share" id="btnShare">分享</button>
  </header>

  <div class="ledger-body">
    <p class="ledger-total"><b id="pieTotal">0</b><i>元</i></p>

    <div class="ledger-progress">
      <div class="ledger-bar"><i id="ledgerFill"></i></div>
      <div class="ledger-figures">
        <p><span>已付</span><b id="piePaid">0</b></p>
        <p class="is-unpaid"><span>未付</span><b id="pieUnpaid">0</b></p>
      </div>
    </div>
  </div>
</section>

<div class="home-body">
  <section class="block">
    <header class="block-head">
      <h2>项目账目</h2>
      <p>勾选的项目计入上方合计</p>
      <button type="button" class="link-btn" id="btnAllProjects">全选</button>
    </header>
    <div class="ledger-table" id="homeProjects"></div>
  </section>

  <section class="block quick">
    <header class="block-head">
      <h2>常用功能</h2>
    </header>
    <nav class="quick-strip" aria-label="常用功能">
      <?php foreach ($entries as $e): ?>
      <a class="quick-item" href="<?php echo h($e['url']); ?>">
        <img src="<?php echo h($e['icon']); ?>" alt="" onerror="this.src='images/logo.png'">
        <span><?php echo h($e['name']); ?></span>
      </a>
      <?php endforeach; ?>
    </nav>
  </section>
</div>

<script>
window.HOME_PROJECTS = <?php echo json_encode($projectData, JSON_UNESCAPED_UNICODE); ?>;
window.HOME_TOTAL = {earn: <?php echo (float)$sumEarn; ?>, paid: <?php echo (float)$sumPaid; ?>};
</script>
<?php
page_end(array('nav' => true, 'navActive' => 'home', 'js' => array('home.js?v=3')));
