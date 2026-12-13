<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
page_head(array('title' => '对账', 'back' => 'index.php', 'page' => 'reconcile'));
?>
<div class="rec-proj-bar">
  <span class="rec-proj-label">项目：</span>
  <div class="proj-pick">
    <button type="button" class="rec-proj-btn" id="recProjBtn">
      <span id="recProjName">所有项目</span><span class="proj-caret">▾</span>
    </button>
    <div class="proj-pop" id="recProjPop"></div>
  </div>
</div>

<div class="flow-sum">
  <div class="flow-sum-item">
    <span class="flow-sum-label">工天合计</span>
    <span class="flow-sum-num" id="recSumQty">0</span>
  </div>
  <div class="flow-sum-item">
    <span class="flow-sum-label">金额合计</span>
    <span class="flow-sum-num" id="recSumEarn">0.0</span>
  </div>
  <div class="flow-sum-item">
    <span class="flow-sum-label">付款合计</span>
    <span class="flow-sum-num flow-sum-pay" id="recSumPay">0.0</span>
  </div>
  <div class="flow-sum-item">
    <span class="flow-sum-label">剩余</span>
    <span class="flow-sum-num" id="recSumLeft">0.0</span>
  </div>
</div>

<div id="recList"></div>
<div class="empty" id="recEmpty" style="display:none">暂无数据</div>
<?php
page_end(array('js' => array('stat.js?v=4')));
