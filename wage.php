<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
page_head(array('title' => '工资管理', 'back' => 'auto', 'backUrl' => 'index.php', 'page' => 'wage',
    'right' => '<button type="button" class="btn btn-sm btn-primary" id="btnAdd">+ 添加工种</button>'));
?>
<div class="field-hint" style="background:#fff;margin-bottom:14px">按工种设置每天工资，成员记工时自动按所属工种计算工钱。点卡片可修改。</div>
<div class="wage-grid" id="jobList"></div>
<div class="empty" id="jobEmpty" style="display:none">还没有工种，点右上角「+ 添加工种」新建</div>

<!-- 工种编辑弹窗 -->
<div class="mask" id="sheetJob">
  <div class="dialog job-dialog">
    <div class="dialog-title" id="jobDialogTitle">添加工种</div>
    <div class="job-form">
      <div class="field">
        <span class="field-label">工种</span>
        <input class="js-field" type="text" id="jobName" maxlength="20" placeholder="如 大工 / 小工 / 钢筋工">
      </div>
      <div class="field">
        <span class="field-label">每天工资</span>
        <input class="js-field" type="number" id="jobWage" min="0" step="0.01" placeholder="元/天">
        <span class="job-unit">元/天</span>
      </div>
      <div class="field">
        <span class="field-label">计工时长</span>
        <input class="js-field" type="number" id="jobHours" min="1" max="24" step="0.5" placeholder="10">
        <span class="job-unit">小时算1个工</span>
      </div>
      <div class="field-hint" style="padding-left:0">每天工资 ÷ 计工时长 = 每小时工资，加班和小时工都按此计算。工地常见 10 小时算 1 个工。</div>
    </div>
    <div class="dialog-actions job-dialog-actions">
      <button class="dlg-btn danger" type="button" id="btnJobDelete" style="display:none;margin-right:auto">删除</button>
      <button class="dlg-btn" type="button" data-close="sheetJob">取消</button>
      <button class="dlg-btn primary" type="button" id="btnJobSave">保存</button>
    </div>
  </div>
</div>
<?php
page_end(array('js' => array('wage.js?v=2')));
