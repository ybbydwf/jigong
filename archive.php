<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/helpers.php';
require_login();
$pickMode = isset($_GET['pick']) ? (int)$_GET['pick'] : 0;
$initProjectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
page_head(array('title' => '归档人员', 'back' => 'auto', 'backUrl' => 'members.php', 'page' => 'archive'));
?>
<?php if ($pickMode): ?>
<div class="arc-tip">这里是当前不在任何项目里的工友。选中后会直接加入本项目，并从归档列表中移出。</div>
<?php else: ?>
<div class="arc-tip">归档人员就是当前不在任何项目里的人。加入某个项目后会自动从这里的移出；等那个项目再把他归档，才会重新出现在这里。</div>
<?php endif; ?>

<div class="arc-toolbar">
  <div class="arc-search">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.2-3.2"/></svg>
    <input type="text" id="arcSearch" placeholder="搜索姓名 / 手机号 / 工种">
  </div>
  <button class="arc-batch" type="button" id="btnBatch">批量删除</button>
</div>

<div class="arc-list" id="arcList"></div>
<div class="empty" id="arcEmpty" style="display:none">暂无归档人员</div>

<div class="arc-batchbar" id="arcBatchBar" style="display:none">
  <span class="arc-batch-count" id="arcBatchCount">已选 0 人</span>
  <button class="btn btn-plain btn-sm" type="button" id="btnBatchAll">全选</button>
  <button class="btn btn-plain btn-sm" type="button" id="btnBatchCancel">取消</button>
  <button class="btn btn-danger btn-sm" type="button" id="btnBatchDelete">彻底删除</button>
</div>

<script>window.ARC_PICK = <?php echo $pickMode ? 1 : 0; ?>; window.ARC_PROJECT = <?php echo $initProjectId; ?>;</script>
<?php
page_end(array('js' => array('archive.js?v=6')));
