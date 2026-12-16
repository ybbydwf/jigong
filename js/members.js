/* 成员管理 */
(function () {
  'use strict';

  var members = [];
  var keyword = '';
  var selected = {};
  var tab = 'list';
  var applications = [];
  var currentApplyId = 0;
  var projects = [];
  var projectId = 0; // 0 = 所有项目（历史视图）；>0 = 该项目及其通用成员
  var abnormalOn = false; // 是否只看资料不完整的人员
  var batchMode = false;  // 批量归档模式
  var batchPicked = {};

  /* 当前列表可见成员（叠加异常筛选与搜索） */
  function visibleMembers() {
    var k = keyword.toLowerCase();
    return members.filter(function (m) {
      if (abnormalOn && !(m.missing || []).length) { return false; }
      if (!k) { return true; }
      return (m.name || '').toLowerCase().indexOf(k) !== -1 ||
        (m.phone || '').indexOf(k) !== -1 ||
        (m.jobType || '').toLowerCase().indexOf(k) !== -1;
    });
  }

  function batchPickCount() {
    var n = 0;
    for (var k in batchPicked) {
      if (batchPicked[k]) { n++; }
    }
    return n;
  }

  function syncBatchBar() {
    $('batchBar').style.display = batchMode ? '' : 'none';
    if (!batchMode) { return; }
    $('batchCount').textContent = '已选 ' + batchPickCount() + ' 人';
    var list = visibleMembers().filter(function (m) { return !m.isDefault; });
    var all = list.length > 0 && list.every(function (m) { return !!batchPicked[m.id]; });
    $('btnBatchAll').textContent = all ? '取消全选' : '全选';
  }

  function updateCounts() {
    document.querySelectorAll('[data-count="members"]').forEach(function (el) {
      el.textContent = String(members.length);
    });
    document.querySelectorAll('[data-count="pending"]').forEach(function (el) {
      el.textContent = String(applications.length);
    });
    var abnormalCount = members.filter(function (m) { return (m.missing || []).length > 0; }).length;
    document.querySelectorAll('[data-count="abnormal"]').forEach(function (el) {
      el.textContent = String(abnormalCount);
    });
  }

  /* 异常数据卡片：点一次只看资料不完整的人员，再点恢复全部 */
  function setAbnormal(on) {
    abnormalOn = on;
    document.querySelectorAll('.js-stat-abnormal').forEach(function (el) {
      el.classList.toggle('on', on);
    });
  }

  function syncTabs() {
    Array.prototype.forEach.call($('memberTabs').querySelectorAll('.seg-tab'), function (c) {
      c.classList.toggle('active', c.getAttribute('data-tab') === tab);
    });
  }

  Array.prototype.forEach.call(document.querySelectorAll('.js-stat-abnormal'), function (card) {
    card.addEventListener('click', function () {
      setAbnormal(!abnormalOn);
      if (tab !== 'list') {
        tab = 'list';
        syncTabs();
      }
      render();
    });
    card.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        card.click();
      }
    });
  });

  function render() {
    var pendingView = tab === 'pending';
    $('memberStats').style.display = pendingView ? 'none' : '';
    $('pendingStats').style.display = pendingView ? '' : 'none';
    if (tab === 'pending') {
      $('memberList').innerHTML = '';
      $('memberEmpty').style.display = 'none';
      $('batchBar').style.display = 'none';
      renderApply();
      return;
    }
    $('applyList').innerHTML = '';
    var list = visibleMembers();
    if (!list.length) {
      $('memberList').innerHTML = '';
      $('memberEmpty').style.display = '';
      $('memberEmpty').textContent = keyword ? '没有找到匹配的成员' : (abnormalOn ? '没有资料不完整的成员' : '还没有成员');
      syncBatchBar();
      return;
    }
    $('memberEmpty').style.display = 'none';
    $('memberList').innerHTML = list.map(function (m, i) {
      var on = !!batchPicked[m.id];
      var tick = (batchMode && !m.isDefault)
        ? '<span class="arc-tick' + (on ? ' on' : '') + '">' + (on ? '✓' : '') + '</span>'
        : '';
      var avatar = m.avatar
        ? '<img src="' + escapeHtml(m.avatar) + '" alt="">'
        : escapeHtml((m.name || '记').slice(0, 1));
      var avColor = m.avatar ? '' : ' ' + avatarColors[i % avatarColors.length];
      var jobText = m.jobType ? escapeHtml(m.jobType) : '未设工种';
      var hasWage = Number(m.wage) > 0;
      var wageHtml = hasWage
        ? '<b>' + numText(m.wage) + '</b><small>/天</small><em>日工资</em>'
        : '<b class="none">未设</b><em>日工资</em>';
      var phone = (m.phone || '').trim();
      var tel = phone ? 'tel:' + escapeHtml(phone) : '';
      var missing = m.missing || [];
      var warnHtml = missing.length
        ? '<span class="m-warn" tabindex="0" role="button" aria-label="资料不完整" data-tip="' +
          escapeHtml('资料不完整，缺少 ' + missing.length + ' 项：\n' + missing.join('\n')) + '">!</span>'
        : '';
      var nameHtml = tel
        ? '<a class="m-name m-tel" href="' + tel + '">' + escapeHtml(m.name) + warnHtml + (m.isDefault ? ' <span class="tag" style="font-size:10px">本人</span>' : '') + '</a>'
        : '<span class="m-name">' + escapeHtml(m.name) + warnHtml + (m.isDefault ? ' <span class="tag" style="font-size:10px">本人</span>' : '') + '</span>';
      var phoneHtml = tel
        ? '<a class="m-phone m-tel" href="' + tel + '">' + escapeHtml(phone) + '</a>'
        : '<span class="m-phone">未填手机号</span>';
      var age = Number(m.age) || 0;
      var ageCls = ageLevel(age);
      var ageHtml = age ? '<span class="m-age">' + age + '岁</span>' : '';
      // 综合评分徽章：三项合计，悬停看各维度星数
      var starTotal = Number(m.starTotal) || 0;
      var starHtml = starTotal
        ? '<span class="m-stars" title="' + escapeHtml('金融 ' + (Number(m.starFinance) || 0) + ' 星 · 技术 ' +
          (Number(m.starSkill) || 0) + ' 星 · 可靠 ' + (Number(m.starReliable) || 0) + ' 星') + '">★ ' + starTotal + '/15</span>'
        : '';
      return '<div class="member-cell' + (ageCls ? ' ' + ageCls : '') + (on ? ' sel' : '') + '" data-id="' + m.id + '">' +
        tick +
        '<span class="cell-avatar' + avColor + '">' + avatar + '</span>' +
        '<span class="m-info">' + nameHtml + phoneHtml + '<span class="m-job-tag">' + jobText + '</span>' + ageHtml + starHtml + '</span>' +
        '<span class="m-wage">' + wageHtml + '</span>' +
        '<a class="chev-link" href="member_edit.php?id=' + m.id + '&project_id=' + projectId + '" aria-label="修改"><i class="chev"></i></a>' +
      '</div>';
    }).join('');
    syncBatchBar();
  }

  var avatarColors = ['av-blue', 'av-green', 'av-orange', 'av-purple', 'av-red', 'av-teal'];

  /* 资料不完整感叹号：桌面端悬停显示，触屏点按切换 */
  document.addEventListener('click', function (e) {
    var warn = e.target.closest ? e.target.closest('.m-warn') : null;
    var opened = warn && warn.classList.contains('show');
    document.querySelectorAll('.m-warn.show').forEach(function (el) { el.classList.remove('show'); });
    if (!warn) { return; }
    e.preventDefault();
    e.stopPropagation();
    if (!opened) { warn.classList.add('show'); }
  });

  /* 54-56 黄、>56 红，年龄由接口按身份证号实时计算，不入库 */
  function ageLevel(age) {
    age = Number(age) || 0;
    if (age >= 54 && age <= 56) { return 'age-warn'; }
    if (age > 56) { return 'age-danger'; }
    return '';
  }

  function renderApply() {
    if (!applications.length) {
      $('applyList').innerHTML = '<div class="empty">暂无待确认报名</div>';
      return;
    }
    $('applyList').innerHTML = applications.map(function (a, i) {
      var avatar = '<span class="cell-avatar ' + avatarColors[i % avatarColors.length] + '">' + escapeHtml((a.name || '报').slice(0, 1)) + '</span>';
      var phone = (a.phone || '').trim();
      var sub = (a.project_name || '未选项目') + ' · ' + (a.created_at || '');
      var age = Number(a.age) || 0;
      var ageCls = ageLevel(age);
      var ageHtml = age ? '<span class="m-age">' + age + '岁</span>' : '';
      return '<div class="pending-card' + (ageCls ? ' ' + ageCls : '') + '">' +
        avatar +
        '<span class="m-info">' +
          '<span class="m-name">' + escapeHtml(a.name || '未填姓名') + '</span>' +
          '<span class="m-phone">' + (phone ? escapeHtml(phone) : '未填手机号') + '</span>' +
          '<span class="m-job-tag">' + escapeHtml(a.job_type || '未选工种') + '</span>' + ageHtml +
          '<span class="p-sub">' + escapeHtml(sub) + '</span>' +
        '</span>' +
        '<span class="p-status">待确认</span>' +
        '<button class="btn btn-sm btn-plain" type="button" data-view="' + a.id + '">查看</button>' +
      '</div>';
    }).join('');
  }

  /* 报名资料完整性：逐项标出已填 / 未填，重要字段优先提示 */
  function renderApplyDetail(app) {
    var fields = [
      { key: 'name', label: '姓名', important: true },
      { key: 'phone', label: '手机号', important: true },
      { key: 'job_type', label: '工种', important: true },
      { key: 'id_card', label: '身份证号', important: true },
      { key: 'bank_card', label: '银行卡号', important: true },
      { key: 'bank_name', label: '开户行', important: true },
      { key: 'bank_code', label: '联行号 / 支行号', important: false }
    ];
    var photos = [
      { key: 'bank_card_photo', label: '银行卡照片' },
      { key: 'id_card_front', label: '身份证正面' },
      { key: 'id_card_back', label: '身份证反面' }
    ];
    var missing = 0;
    var fieldHtml = fields.map(function (f) {
      var val = String(app[f.key] || '').trim();
      var filled = val !== '';
      if (!filled && f.important) { missing++; }
      return '<div class="ad-row' + (filled ? '' : ' missing') + '">' +
        '<span class="ad-label">' + f.label + (f.important ? '<em>重要</em>' : '') + '</span>' +
        '<span class="ad-value">' + (filled ? escapeHtml(val) : '未填写') + '</span>' +
        '<span class="ad-state">' + (filled ? '已填' : '未填') + '</span>' +
      '</div>';
    }).join('');
    var photoHtml = photos.map(function (p) {
      var val = String(app[p.key] || '').trim();
      var filled = val !== '';
      if (!filled) { missing++; }
      return '<div class="ad-photo' + (filled ? '' : ' missing') + '">' +
        '<div class="ad-photo-box">' + (filled ? '<img src="' + escapeHtml(val) + '" alt="">' : '<span>未上传</span>') + '</div>' +
        '<span class="ad-photo-label">' + p.label + '</span>' +
        '<span class="ad-state">' + (filled ? '已上传' : '未上传') + '</span>' +
      '</div>';
    }).join('');
    var summary = missing
      ? '<b class="warn">还缺 ' + missing + ' 项重要资料</b><span>请核对后再决定通过或驳回</span>'
      : '<b class="ok">资料填写完整</b><span>姓名、联系方式、身份与收款信息齐全</span>';
    $('applyDetailTitle').textContent = (app.name || '报名人员') + ' · 报名资料';
    $('applyDetailBody').innerHTML =
      '<div class="ad-summary' + (missing ? ' warn' : ' ok') + '">' + summary + '</div>' +
      '<div class="ad-sec">基本信息 / 收款信息</div>' +
      '<div class="ad-rows">' + fieldHtml + '</div>' +
      '<div class="ad-sec">证件照片</div>' +
      '<div class="ad-photos">' + photoHtml + '</div>' +
      '<div class="ad-meta">来源项目：' + escapeHtml(app.project_name || '未选项目') + ' · 提交时间：' + escapeHtml(app.created_at || '') + '</div>';
  }

  function loadApply() {
    apiGet('admin/member_api.php?action=applications&status=0').then(function (res) {
      applications = (res.code === 0 && res.data) || [];
      $('applyNum').textContent = applications.length ? String(applications.length) : '';
      updateCounts();
      if (tab === 'pending') { renderApply(); }
    });
  }

  /* ---------- 项目切换 ---------- */
  function projectQuery() {
    return projectId > 0 ? '&project_id=' + projectId : '';
  }

  /* ---------- 添加成员：先选手动新增还是从归档人员添加 ---------- */
  $('btnAddMember').addEventListener('click', function () {
    openSheet('sheetAddMode');
  });

  $('btnAddManual').addEventListener('click', function () {
    location.href = 'member_edit.php?project_id=' + projectId;
  });

  $('btnAddArchive').addEventListener('click', function () {
    location.href = 'archive.php?pick=1&project_id=' + projectId;
  });

  /* ---------- 批量归档：勾选后一次性移出本项目 ---------- */
  $('btnBatchArchive').addEventListener('click', function () {
    batchMode = true;
    batchPicked = {};
    if (tab !== 'list') {
      tab = 'list';
      syncTabs();
    }
    render();
  });

  $('memberList').addEventListener('click', function (e) {
    if (!batchMode) { return; }
    var cell = e.target.closest('[data-id]');
    e.preventDefault();
    e.stopPropagation();
    if (!cell) { return; }
    var id = Number(cell.getAttribute('data-id'));
    var m = members.filter(function (x) { return Number(x.id) === id; })[0];
    if (!m || m.isDefault) { return; }
    batchPicked[id] = !batchPicked[id];
    render();
  }, true);

  $('btnBatchAll').addEventListener('click', function () {
    var list = visibleMembers().filter(function (m) { return !m.isDefault; });
    var all = list.length > 0 && list.every(function (m) { return !!batchPicked[m.id]; });
    list.forEach(function (m) { batchPicked[m.id] = !all; });
    render();
  });

  $('btnBatchCancel').addEventListener('click', function () {
    batchMode = false;
    batchPicked = {};
    render();
  });

  $('btnBatchArchiveOk').addEventListener('click', function () {
    var ids = [];
    for (var k in batchPicked) {
      if (batchPicked[k]) { ids.push(Number(k)); }
    }
    if (!ids.length) { toast('请先选择要归档的成员'); return; }
    confirmDialog('归档所选 ' + ids.length + ' 位成员？归档后他们不再出现在本项目名单，历史记工与付款都会保留，可在「基础管理 → 归档人员」找回。', { danger: true, okText: '归档' }).then(function (ok) {
      if (!ok) { return; }
      apiPost('admin/member_api.php?action=archive_batch', { ids: ids }).then(function (res) {
        if (res.code !== 0) { toast(res.msg || '归档失败'); return; }
        toast(res.msg || '已归档');
        batchMode = false;
        batchPicked = {};
        loadMembers();
        loadApply();
      });
    });
  });

  function renderProjectSelect() {
    var opts = '<option value="0">所有项目</option>';
    projects.forEach(function (p) {
      opts += '<option value="' + p.id + '">' + escapeHtml(p.name) + '</option>';
    });
    $('memberProject').innerHTML = opts;
    $('memberProject').value = String(projectId);
  }

  function loadProjects(cb) {
    apiGet('admin/project_api.php?action=list').then(function (res) {
      projects = (res.code === 0 && res.data) || [];
      renderProjectSelect();
      if (cb) { cb(); }
    });
  }

  $('memberProject').addEventListener('change', function () {
    projectId = Number(this.value) || 0;
    loadMembers();
    loadApply();
  });

  function loadMembers() {
    apiGet('admin/member_api.php?action=list' + projectQuery()).then(function (res) {
      if (res.code === 0) {
        members = res.data || [];
        updateCounts();
        render();
      }
    });
  }

  // 初始项目：优先取项目详情页带过来的 project_id，否则默认「所有项目」
  var initPid = window.MEMBER_INIT_PROJECT || 0;
  loadProjects(function () {
    projectId = projects.some(function (p) { return Number(p.id) === initPid; }) ? initPid : 0;
    $('memberProject').value = String(projectId);
    loadMembers();
    loadApply();
  });

  $('memberTabs').addEventListener('click', function (e) {
    var b = e.target.closest('[data-tab]');
    if (!b) { return; }
    tab = b.getAttribute('data-tab');
    Array.prototype.forEach.call($('memberTabs').querySelectorAll('.seg-tab'), function (c) { c.classList.remove('active'); });
    b.classList.add('active');
    render();
  });

  /* ---------- 右下角悬浮操作球：悬停展开，点击兼容触屏 ---------- */
  (function () {
    var fab = $('memberFab');
    var toggle = $('fabToggle');
    if (!fab || !toggle) { return; }
    function setOpen(open) {
      fab.classList.toggle('open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    toggle.addEventListener('click', function (e) {
      e.stopPropagation();
      setOpen(!fab.classList.contains('open'));
    });
    fab.addEventListener('mouseleave', function () { setOpen(false); });
    document.addEventListener('click', function (e) {
      if (!fab.contains(e.target)) { setOpen(false); }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { setOpen(false); }
    });
  })();

  $('applyList').addEventListener('click', function (e) {
    var viewBtn = e.target.closest('[data-view]');
    if (!viewBtn) { return; }
    var id = Number(viewBtn.getAttribute('data-view'));
    var app = applications.filter(function (a) { return Number(a.id) === id; })[0];
    if (!app) { return; }
    currentApplyId = id;
    renderApplyDetail(app);
    openSheet('sheetApplyDetail');
  });

  $('btnApplyApprove').addEventListener('click', function () {
    if (!currentApplyId) { return; }
    apiPost('admin/member_api.php?action=approve', { id: currentApplyId }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '操作失败'); return; }
      closeSheet('sheetApplyDetail');
      toast('已确认为正式成员');
      currentApplyId = 0;
      loadApply();
      loadMembers();
    });
  });

  $('btnApplyReject').addEventListener('click', function () {
    if (!currentApplyId) { return; }
    confirmDialog('确定驳回这条报名吗？对方可修改后重新提交。', { danger: true, okText: '驳回' }).then(function (ok) {
      if (!ok) { return; }
      apiPost('admin/member_api.php?action=reject', { id: currentApplyId }).then(function (res) {
        if (res.code !== 0) { toast(res.msg || '操作失败'); return; }
        closeSheet('sheetApplyDetail');
        toast('已驳回');
        currentApplyId = 0;
        loadApply();
      });
    });
  });

  /* ---------- 生成填写链接 ---------- */
  $('btnInvite').addEventListener('click', function () {
    $('inviteUrl').value = '';
    $('btnCopyUrl').style.display = 'none';
    apiGet('admin/project_api.php?action=list&status=1').then(function (res) {
      var list = ((res.code === 0 && res.data) || []).filter(function (p) { return Number(p.owner) !== 0; });
      $('inviteProject').innerHTML = list.map(function (p) {
        return '<option value="' + p.id + '">' + escapeHtml(p.name) + '</option>';
      }).join('') || '<option value="">暂无项目</option>';
      if (projectId > 0) { $('inviteProject').value = String(projectId); }
      openSheet('sheetInvite');
    });
  });

  $('btnGenUrl').addEventListener('click', function () {
    var pid = Number($('inviteProject').value);
    if (!pid) { toast('请先在「项目管理」创建项目'); return; }
    apiPost('admin/member_api.php?action=invite_create', { project_id: pid }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '生成失败'); return; }
      var url = res.data.url;
      try { url = new URL(url, location.href).href; } catch (e) {}
      $('inviteUrl').value = url;
      $('btnCopyUrl').style.display = '';
      toast('链接已生成，复制发给工友');
    });
  });

  $('btnCopyUrl').addEventListener('click', function () {
    var url = $('inviteUrl').value;
    if (!url) { return; }
    function done() { toast('已复制'); }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(done, function () { fallback(); });
    } else { fallback(); }
    function fallback() {
      $('inviteUrl').focus();
      $('inviteUrl').select();
      try { document.execCommand('copy'); done(); } catch (e) { toast('请长按链接手动复制'); }
    }
  });

  $('searchInput').addEventListener('input', function () {
    keyword = this.value.trim();
    render();
  });

  $('btnExport').addEventListener('click', function () {
    if (!members.length) { toast('还没有成员可以导出'); return; }
    // 默认全部不勾选，由用户自行选择要导出的成员
    selected = {};
    renderExportList();
    openSheet('sheetExport');
  });

  function selectedIds() {
    return members.filter(function (m) { return selected[m.id]; }).map(function (m) { return m.id; });
  }

  function syncExportTools() {
    var ids = selectedIds();
    $('exportCount').textContent = '已选 ' + ids.length + ' / ' + members.length + ' 人';
    $('exportAll').checked = ids.length === members.length;
    Array.prototype.forEach.call(document.querySelectorAll('#sheetExport .export-formats .btn'), function (b) {
      b.disabled = ids.length === 0;
    });
  }

  function renderExportList() {
    $('exportList').innerHTML = members.map(function (m) {
      return '<label class="export-item">' +
        '<input type="checkbox" data-id="' + m.id + '"' + (selected[m.id] ? ' checked' : '') + '>' +
        '<span class="e-name">' + escapeHtml(m.name) + (m.isDefault ? ' <span class="tag" style="font-size:10px">本人</span>' : '') + '</span>' +
        '<span class="e-sub">' + escapeHtml(m.phone || '未填手机号') + '</span>' +
      '</label>';
    }).join('');
    syncExportTools();
  }

  $('exportList').addEventListener('change', function (e) {
    var el = e.target;
    if (!el || el.type !== 'checkbox' || !el.getAttribute('data-id')) { return; }
    selected[el.getAttribute('data-id')] = el.checked;
    syncExportTools();
  });

  $('exportAll').addEventListener('change', function () {
    var on = this.checked;
    members.forEach(function (m) { selected[m.id] = on; });
    renderExportList();
  });

  document.querySelectorAll('#sheetExport .export-formats .btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var ids = selectedIds();
      if (!ids.length) { toast('请先选择要导出的成员'); return; }
      var url = 'admin/member_export.php?format=' + btn.getAttribute('data-format') + '&ids=' + ids.join(',');
      if (projectId > 0) { url += '&project_id=' + projectId; }
      window.location.href = url;
    });
  });
})();
