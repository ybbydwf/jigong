<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
page_head(array('title' => '考勤表', 'back' => 'index.php', 'page' => 'attendance',
    'right' => '<button type="button" id="btnDownload" style="color:#2f6be6;font-size:15px">下载</button>'));
?>
<div class="period-bar">
  <div class="pb-left">
    <span>日期</span>
    <input type="date" id="startInput" class="pb-date">
    <span class="pb-sep">至</span>
    <input type="date" id="endInput" class="pb-date">
  </div>
  <div class="proj-pick">
    <button type="button" class="proj-btn" id="projBtn">
      <span id="projName">所有项目</span><span class="proj-caret">▾</span>
    </button>
    <div class="proj-pop" id="projPop"></div>
  </div>
</div>

<div class="att-scroll">
  <table class="att-table" id="attTable"></table>
</div>
<div class="field-hint">「正」表示正工工数，「加」表示加班小时。</div>

<!-- 下载格式选择 -->
<div class="mask bottom" id="sheetDownload">
  <div class="sheet">
    <div class="sheet-head">
      <button class="sheet-cancel" type="button" data-close="sheetDownload">取消</button>
      <span>下载考勤表</span>
      <span style="width:48px"></span>
    </div>
    <div class="sheet-list">
      <div class="sheet-item" data-format="excel">Excel（.xlsx）</div>
      <div class="sheet-item" data-format="pdf">PDF</div>
    </div>
  </div>
</div>
<?php
page_end(array('js' => array('stat.js?v=4')));
