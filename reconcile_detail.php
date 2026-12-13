<?php
require_once __DIR__ . '/inc/layout.php';
require_login();

$memberId = isset($_GET['member_id']) ? (int)$_GET['member_id'] : 0;
$projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

page_head(array('title' => '对账详情', 'back' => 'reconcile.php', 'page' => 'reconcileDetail'));
?>
<div class="rd-head">
  <div class="rd-name" id="rdName">--</div>
  <div class="rd-sub" id="rdSub"></div>
</div>

<div class="flow-sum" style="margin-bottom:10px">
  <div class="flow-sum-item">
    <span class="flow-sum-label">工天合计</span>
    <span class="flow-sum-num" id="rdQty">0</span>
  </div>
  <div class="flow-sum-item">
    <span class="flow-sum-label">金额合计</span>
    <span class="flow-sum-num" id="rdEarn">0.0</span>
  </div>
  <div class="flow-sum-item">
    <span class="flow-sum-label">付款合计</span>
    <span class="flow-sum-num flow-sum-pay" id="rdPay">0.0</span>
  </div>
  <div class="flow-sum-item">
    <span class="flow-sum-label">剩余</span>
    <span class="flow-sum-num" id="rdLeft">0.0</span>
  </div>
</div>

<div class="rd-sec">记工明细</div>
<div class="flow-group" id="rdWorks"></div>
<div class="empty" id="rdWorksEmpty" style="display:none">暂无记工</div>

<div class="rd-sec" id="rdExpTitle" style="display:none">其他费用</div>
<div class="flow-group" id="rdExps"></div>

<div class="rd-sec">付款明细</div>
<div class="flow-group" id="rdPays"></div>
<div class="empty" id="rdPaysEmpty" style="display:none">暂无付款</div>

<script>
window.RD = { member_id: <?php echo $memberId; ?>, project_id: <?php echo $projectId; ?> };
</script>
<?php
page_end(array('js' => array('stat.js?v=6')));
