<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/schema.php';
require_login();
ensure_schema();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$backUrl = 'members.php' . ($projectId > 0 ? '?project_id=' . $projectId : '');
page_head(array('title' => $id ? '修改成员' : '添加成员', 'back' => 'auto', 'backUrl' => $backUrl, 'page' => 'memberEdit'));
?>
<div class="form-layout">
  <div class="form-main">
    <div class="card form-fields">
      <div class="field mf-name">
        <span class="field-label">姓名</span>
        <input class="js-field" type="text" id="memberName" maxlength="20" placeholder="请输入姓名">
      </div>
      <div class="field mf-avatar">
        <span class="field-label">头像</span>
        <div class="avatar-edit">
          <div class="avatar-box" id="avatarBox">
            <img src="<?php echo h(default_avatar()); ?>" alt="" id="avatarImg">
            <span id="avatarChar" style="display:none">记</span>
          </div>
          <div class="avatar-tip" id="avatarTip">点击头像查看大图</div>
        </div>
        <input type="file" id="avatarFile" accept="image/*" hidden>
      </div>
      <div class="field mf-job">
        <span class="field-label">工种</span>
        <select class="js-field" id="memberJob">
          <option value="">请选择工种</option>
        </select>
      </div>
      <div class="field mf-bankcard">
        <span class="field-label">银行卡号</span>
        <input class="js-field" type="text" id="bankCard" maxlength="30" placeholder="选填">
      </div>
      <div class="field mf-phone">
        <span class="field-label">手机号</span>
        <input class="js-field" type="tel" id="memberPhone" maxlength="11" placeholder="选填，11 位手机号">
      </div>
      <div class="field mf-bankname">
        <span class="field-label">开户行</span>
        <input class="js-field" type="text" id="bankName" maxlength="100" placeholder="如 农业银行朝阳支行">
      </div>
      <div class="field mf-idcard">
        <span class="field-label">身份证号</span>
        <input class="js-field" type="text" id="idCard" maxlength="20" placeholder="选填">
      </div>
      <div class="field mf-bankcode">
        <span class="field-label">支付行号</span>
        <input class="js-field" type="text" id="bankCode" maxlength="30" placeholder="联行号 / 支行号">
      </div>
      <div class="field mf-age" id="ageField">
        <span class="field-label">年龄</span>
        <span class="age-value" id="memberAge">未填写</span>
      </div>
    </div>

    <div class="card doc-card">
      <div class="doc-title">证件照片</div>
      <div class="doc-hint">按顺序上传：银行卡照片、身份证正面、身份证反面，导出时也是这个顺序。</div>
      <div class="doc-photos">
        <div class="doc-photo">
          <div class="doc-name">银行卡照片</div>
          <div class="doc-box" data-key="bank_card_photo"><img alt="" id="img_bank_card_photo" style="display:none"><span class="doc-add">+</span></div>
          <button type="button" class="doc-del" data-clear="bank_card_photo">×</button>
        </div>
        <div class="doc-photo">
          <div class="doc-name">身份证正面</div>
          <div class="doc-box" data-key="id_card_front"><img alt="" id="img_id_card_front" style="display:none"><span class="doc-add">+</span></div>
          <button type="button" class="doc-del" data-clear="id_card_front">×</button>
        </div>
        <div class="doc-photo">
          <div class="doc-name">身份证反面</div>
          <div class="doc-box" data-key="id_card_back"><img alt="" id="img_id_card_back" style="display:none"><span class="doc-add">+</span></div>
          <button type="button" class="doc-del" data-clear="id_card_back">×</button>
        </div>
      </div>
    </div>

    <div class="card rate-card">
      <div class="doc-title">综合评分</div>
      <div class="doc-hint">金融、技术、可靠各 5 颗星。点星星打分，再点当前星数可清零。</div>
      <div class="rate-rows">
        <div class="rate-row" data-rate="finance">
          <span class="rate-label">金融</span>
          <span class="rate-stars">
            <button type="button" class="rate-star" data-star="1">★</button>
            <button type="button" class="rate-star" data-star="2">★</button>
            <button type="button" class="rate-star" data-star="3">★</button>
            <button type="button" class="rate-star" data-star="4">★</button>
            <button type="button" class="rate-star" data-star="5">★</button>
          </span>
          <span class="rate-val">未评分</span>
        </div>
        <div class="rate-row" data-rate="skill">
          <span class="rate-label">技术</span>
          <span class="rate-stars">
            <button type="button" class="rate-star" data-star="1">★</button>
            <button type="button" class="rate-star" data-star="2">★</button>
            <button type="button" class="rate-star" data-star="3">★</button>
            <button type="button" class="rate-star" data-star="4">★</button>
            <button type="button" class="rate-star" data-star="5">★</button>
          </span>
          <span class="rate-val">未评分</span>
        </div>
        <div class="rate-row" data-rate="reliable">
          <span class="rate-label">可靠</span>
          <span class="rate-stars">
            <button type="button" class="rate-star" data-star="1">★</button>
            <button type="button" class="rate-star" data-star="2">★</button>
            <button type="button" class="rate-star" data-star="3">★</button>
            <button type="button" class="rate-star" data-star="4">★</button>
            <button type="button" class="rate-star" data-star="5">★</button>
          </span>
          <span class="rate-val">未评分</span>
        </div>
      </div>
    </div>
  </div>
</div>
<input type="file" id="docFile" accept="image/*" hidden>

<div class="bottom-btn">
  <button class="btn btn-primary" type="button" id="btnSave">保存成员资料</button>
  <button class="btn btn-plain btn-archive" type="button" id="btnArchive" style="display:none">归档该成员</button>
  <button class="btn btn-primary btn-archive" type="button" id="btnJoin" style="display:none">加入项目</button>
</div>

<!-- 归档成员：选择要加入的项目 -->
<div class="mask bottom" id="sheetJoin">
  <div class="sheet">
    <div class="sheet-head">选择要加入的项目
      <button class="sheet-cancel" type="button" data-close="sheetJoin">取消</button>
    </div>
    <div class="arc-pick">
      <select class="js-field" id="joinProject"></select>
      <button class="btn btn-primary" type="button" id="btnJoinOk">加入</button>
    </div>
  </div>
</div>

<!-- 点击照片放大预览；更换照片请在弹窗内点击「更改照片」 -->
<div class="photo-lightbox" id="photoLightbox" aria-hidden="true">
  <div class="photo-lightbox-dialog" role="dialog" aria-modal="true" aria-label="照片预览">
    <div class="pl-head">
      <strong id="plTitle">照片预览</strong>
      <button class="pl-close" type="button" id="plClose" aria-label="关闭预览">×</button>
    </div>
    <div class="pl-body"><img id="plImg" alt=""></div>
    <div class="pl-foot">
      <button class="btn btn-primary btn-sm" type="button" id="plChange">更改照片</button>
    </div>
  </div>
</div>

<script>window.MEMBER_ID = <?php echo $id; ?>; window.MEMBER_PROJECT = <?php echo $projectId; ?>;</script>
<?php
page_end(array('js' => array('member_edit.js?v=14')));
