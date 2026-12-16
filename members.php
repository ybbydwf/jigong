<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/helpers.php';
require_login();
$initProjectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
page_head(array('title' => '成员管理', 'back' => 'auto', 'backUrl' => 'index.php', 'page' => 'members'));
?>
<div class="member-proj-bar">
  <span class="member-proj-label">项目：</span>
  <select class="js-field member-proj-select" id="memberProject"></select>
</div>
<div class="member-stats" id="memberStats">
  <div class="member-stat">
    <span class="ms-label">在册人员</span>
    <span class="ms-value"><b data-count="members">0</b><span>人</span></span>
  </div>
  <div class="member-stat pending">
    <span class="ms-label">待确认人员</span>
    <span class="ms-value"><b data-count="pending">0</b><span>人</span></span>
  </div>
  <div class="member-stat abnormal js-stat-abnormal" role="button" tabindex="0" title="只看资料不完整的人员">
    <span class="ms-label">异常数据<em class="ms-hint">资料不完整</em></span>
    <span class="ms-value"><b data-count="abnormal">0</b><span>人</span></span>
  </div>
</div>

<div class="member-stats" id="pendingStats" style="display:none">
  <div class="member-stat">
    <span class="ms-label">在册人员</span>
    <span class="ms-value"><b data-count="members">0</b><span>人</span></span>
  </div>
  <div class="member-stat pending">
    <span class="ms-label">待确认人员</span>
    <span class="ms-value"><b data-count="pending">0</b><span>人</span></span>
  </div>
  <div class="member-stat abnormal js-stat-abnormal" role="button" tabindex="0" title="只看资料不完整的人员">
    <span class="ms-label">异常数据<em class="ms-hint">资料不完整</em></span>
    <span class="ms-value"><b data-count="abnormal">0</b><span>人</span></span>
  </div>
</div>

<div class="member-toolbar" id="memberTabs">
  <div class="seg-tabs">
    <button class="seg-tab active" type="button" data-tab="list">成员</button>
  </div>
  <div class="searchbar">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.2-3.2"/></svg>
    <input type="text" id="searchInput" class="js-field" placeholder="搜索姓名 / 手机号 / 工种">
  </div>
  <div class="seg-tabs">
    <button class="seg-tab" type="button" data-tab="pending">待确认<em class="tab-num" id="applyNum"></em></button>
  </div>
</div>

<div id="memberList"></div>
<div id="applyList"></div>
<div class="empty" id="memberEmpty" style="display:none">还没有成员</div>

<div class="arc-batchbar arc-batchbar-fab" id="batchBar" style="display:none">
  <span class="arc-batch-count" id="batchCount">已选 0 人</span>
  <button class="btn btn-plain btn-sm" type="button" id="btnBatchAll">全选</button>
  <button class="btn btn-plain btn-sm" type="button" id="btnBatchCancel">取消</button>
  <button class="btn btn-danger btn-sm" type="button" id="btnBatchArchiveOk">批量归档</button>
</div>

<div class="member-fab" id="memberFab">
  <div class="fab-menu">
    <div class="member-actions">
      <button class="btn btn-primary" type="button" id="btnAddMember"><span class="fab-mini">+</span>添加成员</button>
      <button class="btn btn-plain" type="button" id="btnExport"><span class="fab-mini">↓</span>导出资料</button>
      <button class="btn btn-plain" type="button" id="btnInvite"><span class="fab-mini">↗</span>生成填写链接</button>
      <button class="btn btn-plain" type="button" id="btnBatchArchive"><span class="fab-mini">⊘</span>批量归档</button>
    </div>
  </div>
  <button class="fab-main" type="button" id="fabToggle" aria-label="展开成员操作" aria-expanded="false" title="成员操作">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
  </button>
</div>

<!-- 添加成员：手动新增 / 从归档人员添加 -->
<div class="mask bottom" id="sheetAddMode">
  <div class="sheet">
    <div class="sheet-head">添加成员
      <button class="sheet-cancel" type="button" data-close="sheetAddMode">取消</button>
    </div>
    <div class="add-mode">
      <button class="btn btn-primary btn-block" type="button" id="btnAddManual">手动添加新成员</button>
      <button class="btn btn-plain btn-block" type="button" id="btnAddArchive">从归档人员添加</button>
      <p class="sheet-tip">归档人员是以前在本项目或其他项目做过、后来归档的工友，选中后资料会带到本项目。</p>
    </div>
  </div>
</div>

<!-- 导出：选择成员与格式 -->
<div class="mask bottom" id="sheetExport">
  <div class="sheet">
    <div class="sheet-head">选择要导出的成员
      <button class="sheet-cancel" type="button" data-close="sheetExport">取消</button>
    </div>
    <div class="export-tools">
      <label><input type="checkbox" id="exportAll"> 全选</label>
      <span id="exportCount"></span>
    </div>
    <div class="sheet-tip">勾选需要导出的成员，再选下方格式</div>
    <div class="sheet-list export-list" id="exportList"></div>
    <div class="export-formats">
      <button type="button" class="btn btn-outline" data-format="word">Word</button>
      <button type="button" class="btn btn-outline" data-format="excel">Excel</button>
      <button type="button" class="btn btn-outline" data-format="pdf">PDF</button>
    </div>
  </div>
</div>
<!-- 生成项目专属填写链接 -->
<div class="mask" id="sheetInvite">
  <div class="dialog">
    <div class="dialog-title">生成填写链接</div>
    <div style="padding:4px 0 2px;display:flex;flex-direction:column;gap:8px">
      <select class="js-field" id="inviteProject"
        style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none"></select>
      <input type="text" id="inviteUrl" readonly placeholder="选择项目后生成链接"
        style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none;font-size:13px">
    </div>
    <div class="dialog-actions">
      <button class="dlg-btn" type="button" data-close="sheetInvite">关闭</button>
      <button class="dlg-btn primary" type="button" id="btnCopyUrl" style="display:none">复制链接</button>
      <button class="dlg-btn primary" type="button" id="btnGenUrl">生成链接</button>
    </div>
  </div>
</div>
<!-- 报名资料详情：查看完整性后再决定通过或驳回 -->
<div class="mask" id="sheetApplyDetail">
  <div class="dialog apply-dialog">
    <button class="dialog-close" type="button" data-close="sheetApplyDetail" aria-label="关闭">×</button>
    <div class="dialog-title" id="applyDetailTitle">报名资料</div>
    <div class="apply-detail" id="applyDetailBody"></div>
    <div class="dialog-actions apply-detail-actions">
      <button class="dlg-btn danger" type="button" id="btnApplyReject">驳回</button>
      <button class="dlg-btn primary" type="button" id="btnApplyApprove">确认为成员</button>
    </div>
  </div>
</div>
<script>window.MEMBER_INIT_PROJECT = <?php echo $initProjectId; ?>;</script>
<?php
page_end(array('js' => array('members.js?v=19')));
