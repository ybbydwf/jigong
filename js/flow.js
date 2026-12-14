/* 流水列表：按成员每人一条 */
(function () {
  'use strict';

  var flows = [];
  var pays = [];
  var pending = [];
  var tab = 'flow';
  var keyword = '';
  var projectId = 0;
  var projects = [];
  var batchMode = false;
  var checked = {};

  function attText(f) {
    var q = Number(f.work_qty);
    if (f.work_type === 'hour' || f.attendance === 'hour') { return numText(q) + '小时'; }
    if (q === 1) { return '1个工'; }
    if (q === 0.5) { return '0.5个工'; }
    if (q === 0) { return '休息'; }
    return numText(q) + '个工';
  }

  function typeText(t) {
    return { point: '点工', hour: '小时工', piece: '计量/件', short: '短工' }[t] || '点工';
  }

  function keyOf(f) { return f.record_id + '_' + f.member_id; }

  function matchPerson(row, k) {
    if ((row.member_name || '').toLowerCase().indexOf(k) !== -1) { return true; }
    return (row.member_phone || '').toLowerCase().indexOf(k) !== -1;
  }

  function match(f) {
    if (projectId !== 0 && Number(f.project_id) !== projectId) { return false; }
    if (!keyword) { return true; }
    var k = keyword.toLowerCase();
    if (matchPerson(f, k)) { return true; }
    return (f.project_name || '').toLowerCase().indexOf(k) !== -1;
  }

  function payMatch(p) {
    if (projectId !== 0 && Number(p.project_id) !== projectId) { return false; }
    if (!keyword) { return true; }
    var k = keyword.toLowerCase();
    if (matchPerson(p, k)) { return true; }
    return (p.project_name || '').toLowerCase().indexOf(k) !== -1;
  }

  // 工天 / 金额 / 付款 / 剩余，跟随搜索与项目筛选
  function updateSummary() {
    var qty = 0;
    var amount = 0;
    var paid = 0;
    flows.forEach(function (f) {
      if (!match(f)) { return; }
      qty += Number(f.work_qty) || 0;
      amount += Number(f.amount) || 0;
    });
    pays.forEach(function (p) {
      if (!payMatch(p)) { return; }
      paid += Math.abs(Number(p.amount) || 0);
    });
    var left = amount - paid;
    var d = $('sumDays');
    var m = $('sumMoney');
    var payEl = $('sumPay');
    var leftEl = $('sumLeft');
    if (d) { d.textContent = numText(qty); }
    if (m) { m.textContent = money(amount); }
    if (payEl) { payEl.textContent = money(paid); }
    if (leftEl) {
      leftEl.textContent = money(left);
      leftEl.classList.toggle('neg', left < 0);
    }
  }

  function render() {
    var sumBox = $('flowSum');
    if (tab === 'pending') {
      if (sumBox) { sumBox.style.display = 'none'; }
      $('flowList').innerHTML = '';
      $('flowEmpty').style.display = 'none';
      renderPending();
      return;
    }
    if (sumBox) { sumBox.style.display = 'flex'; }
    updateSummary();
    $('pendingList').innerHTML = '';
    var groups = {};
    flows.forEach(function (f) {
      if (!match(f)) { return; }
      (groups[f.work_date] = groups[f.work_date] || []).push({ kind: 'work', data: f });
    });
    pays.forEach(function (p) {
      if (!payMatch(p)) { return; }
      (groups[p.pay_date] = groups[p.pay_date] || []).push({ kind: 'pay', data: p });
    });
    var dates = Object.keys(groups).sort().reverse();
    if (!dates.length) {
      $('flowList').innerHTML = '';
      $('flowEmpty').style.display = '';
      return;
    }
    $('flowEmpty').style.display = 'none';

    var html = '';
    dates.forEach(function (date) {
      var dayTotal = 0;
      var dayPay = 0;
      groups[date].sort(function (a, b) { return (a.kind === 'pay' ? 1 : 0) - (b.kind === 'pay' ? 1 : 0); });
      var cols = '<div class="flow-cols">' +
        '<span></span><span>成员</span><span>类型</span><span>项目</span><span>工时 / 备注</span><span>工天</span><span>金额</span><span></span>' +
      '</div>';
      var rows = groups[date].map(function (entry) {
        if (entry.kind === 'pay') {
          var p = entry.data;
          dayPay += Number(p.amount) || 0;
          var psub = [p.item_name, p.pay_method, p.remark].filter(Boolean).join(' · ');
          return '<div class="flow-item flow-pay" data-pay="' + p.id + '">' +
            '<span class="f-col f-check"></span>' +
            '<span class="f-col f-name"><span class="pay-tag">付款</span>' + escapeHtml(p.member_name || '成员已删除') + '</span>' +
            '<span class="f-col f-type">付款</span>' +
            '<span class="f-col f-project">' + escapeHtml(p.project_name || '未选项目') + '</span>' +
            '<span class="f-col f-summary">' + escapeHtml(psub) + '</span>' +
            '<span class="f-col f-qty">—</span>' +
            '<span class="f-col f-amount pay">-' + money(p.amount) + '</span>' +
            '<span class="f-col f-action"></span>' +
          '</div>';
        }
        var f = entry.data;
        dayTotal += Number(f.amount) || 0;
        var k = keyOf(f);
        var badge = '';
        if (Number(f.status) === 0) { badge = '<span class="flow-badge">待确认</span>'; }
        else if (Number(f.status) === 2) { badge = '<span class="flow-badge rejected">已驳回</span>'; }
        var resubmit = (Number(f.status) === 2 && f.is_mine) ?
          '<button class="flow-resubmit" type="button" data-resubmit="' + f.record_id + '">重新提交</button>' : '';
        var summary = '上班 ' + attText(f) + (Number(f.overtime) ? ' · 加班 ' + numText(f.overtime) + 'h' : '');
        return '<div class="flow-item" data-record="' + f.record_id + '" data-member="' + f.member_id + '">' +
          '<span class="f-col f-check">' + (batchMode ? '<input class="flow-check" type="checkbox" data-check="' + k + '"' + (checked[k] ? ' checked' : '') + '>' : '') + '</span>' +
          '<span class="f-col f-name">' + escapeHtml(f.member_name || '') + ' ' + badge + '</span>' +
          '<span class="f-col f-type">' + escapeHtml(typeText(f.work_type)) + '</span>' +
          '<span class="f-col f-project">' + escapeHtml(f.project_name || '') + '</span>' +
          '<span class="f-col f-summary">' + escapeHtml(summary) + '</span>' +
          '<span class="f-col f-qty">' + numText(f.work_qty) + '</span>' +
          '<span class="f-col f-amount">' + money(f.amount) + '</span>' +
          '<span class="f-col f-action">' + resubmit + '</span>' +
        '</div>';
      }).join('');

      html += '<div class="flow-group">' +
        '<div class="flow-date"><span>' + date + '</span><span>合计 ' + money(dayTotal) +
        (dayPay > 0 ? ' · <em style="font-style:normal;color:var(--danger)">付款 -' + money(dayPay) + '</em>' : '') +
        '</span></div>' +
        cols + rows + '</div>';
    });
    $('flowList').innerHTML = html;
  }

  function openPayDetail(id) {
    var p = pays.filter(function (x) { return Number(x.id) === id; })[0];
    if (!p) { return; }
    var rows = [
      ['金额', money(p.amount) + ' 元'],
      ['姓名', p.member_name || '成员已删除'],
      ['项目', p.project_name || '未选项目'],
      ['付款日期', p.pay_date],
      ['名目', p.item_name || '工资'],
      ['方式', p.pay_method || '无'],
      ['备注', p.remark || '无'],
      ['记录时间', p.created_at || '']
    ];
    $('flowPayDetailBody').innerHTML = rows.map(function (x) {
      return '<div class="pay-detail-row"><span>' + escapeHtml(x[0]) + '</span><b>' + escapeHtml(String(x[1])) + '</b></div>';
    }).join('');
    openSheet('sheetFlowPayDetail');
  }

  function updatePendingNum() {
    var el = $('pendingNum');
    if (el) { el.textContent = pending.length ? String(pending.length) : ''; }
  }

  function renderPending() {
    var box = $('pendingList');
    if (!pending.length) {
      box.innerHTML = '<div class="empty">暂无待确认记录</div>';
      return;
    }
    box.innerHTML = pending.map(function (r) {
      var items = (r.items || []).map(function (it) {
        return escapeHtml(it.member_name || '') + ' · ' + numText(it.work_qty) + '个工' +
          (Number(it.amount) ? ' · ' + money(it.amount) : '');
      }).join('<br>');
      return '<div class="pending-card">' +
        '<div class="pending-head"><span>' + escapeHtml(r.project_name || '') + '</span><span>' + money(r.total) + '</span></div>' +
        '<div class="pending-sub">' + escapeHtml(r.work_date) + ' · ' + typeText(r.work_type) +
          ' · 记录人：' + escapeHtml(r.operator_name || '') + '</div>' +
        '<div class="pending-items">' + items + '</div>' +
        '<div class="pending-actions">' +
          '<button type="button" data-reject="' + r.id + '">驳回</button>' +
          '<button type="button" class="solid" data-confirm="' + r.id + '">确认</button>' +
        '</div></div>';
    }).join('');
  }

  function load() {
    Promise.all([
      apiGet('admin/record_api.php?action=flow_list&limit=200'),
      apiGet('admin/stat_api.php?action=payment_records'),
      apiGet('admin/record_api.php?action=pending')
    ]).then(function (res) {
      if (res[0].code !== 0) { toast(res[0].msg || '加载失败'); return; }
      flows = res[0].data || [];
      pays = (res[1].code === 0) ? (res[1].data || []) : [];
      pending = (res[2].code === 0 && res[2].data) ? res[2].data : [];
      updatePendingNum();
      render();
    });
  }

  function loadProjects() {
    apiGet('admin/project_api.php?action=list').then(function (res) {
      if (res.code !== 0) { return; }
      projects = res.data || [];
      renderProjPop();
    });
  }

  function renderProjPop() {
    var pop = $('flowProjPop');
    if (!pop) { return; }
    var list = [{ id: 0, name: '所有项目' }].concat(projects);
    pop.innerHTML = list.map(function (p) {
      var active = Number(p.id) === projectId ? ' active' : '';
      return '<div class="proj-item' + active + '" data-pid="' + p.id + '" data-pname="' + escapeHtml(p.name) + '">' + escapeHtml(p.name) + '</div>';
    }).join('');
  }

  function closeProjPop() {
    var pop = $('flowProjPop');
    if (pop) { pop.classList.remove('show'); }
  }

  $('searchInput').addEventListener('input', function () {
    keyword = this.value.trim();
    render();
  });

  $('flowProjBtn').addEventListener('click', function (e) {
    e.stopPropagation();
    var pop = $('flowProjPop');
    if (pop) { pop.classList.toggle('show'); }
  });

  $('flowProjPop').addEventListener('click', function (e) {
    var item = e.target.closest('.proj-item');
    if (!item) { return; }
    projectId = Number(item.getAttribute('data-pid')) || 0;
    $('flowProjName').textContent = item.getAttribute('data-pname') || '所有项目';
    closeProjPop();
    renderProjPop();
    render();
  });

  document.addEventListener('click', closeProjPop);

  $('flowTabs').addEventListener('click', function (e) {
    var b = e.target.closest('[data-tab]');
    if (!b) { return; }
    tab = b.getAttribute('data-tab');
    Array.prototype.forEach.call($('flowTabs').children, function (c) { c.classList.remove('active'); });
    b.classList.add('active');
    render();
  });

  $('pendingList').addEventListener('click', function (e) {
    var cBtn = e.target.closest('[data-confirm]');
    if (cBtn) {
      var cid = Number(cBtn.getAttribute('data-confirm'));
      apiPost('admin/record_api.php?action=confirm', { id: cid }).then(function (res) {
        if (res.code !== 0) { toast(res.msg || '操作失败'); return; }
        toast('已确认');
        load();
      });
      return;
    }
    var rBtn = e.target.closest('[data-reject]');
    if (rBtn) {
      var rid = Number(rBtn.getAttribute('data-reject'));
      confirmDialog('确定驳回这条记工记录吗？驳回后记录人可修改后重新提交。', { danger: true, okText: '驳回' }).then(function (ok) {
        if (!ok) { return; }
        apiPost('admin/record_api.php?action=reject', { id: rid }).then(function (res) {
          if (res.code !== 0) { toast(res.msg || '操作失败'); return; }
          toast('已驳回');
          load();
        });
      });
    }
  });

  $('flowList').addEventListener('click', function (e) {
    var check = e.target.closest('[data-check]');
    if (check) {
      checked[check.getAttribute('data-check')] = check.checked;
      return;
    }
    var rb = e.target.closest('[data-resubmit]');
    if (rb) {
      e.stopPropagation();
      var sid = Number(rb.getAttribute('data-resubmit'));
      apiPost('admin/record_api.php?action=resubmit', { id: sid }).then(function (res) {
        if (res.code !== 0) { toast(res.msg || '操作失败'); return; }
        toast('已重新提交，等待确认');
        load();
      });
      return;
    }
    if (batchMode) { return; }
    var pay = e.target.closest('[data-pay]');
    if (pay) { openPayDetail(Number(pay.getAttribute('data-pay'))); return; }
    var item = e.target.closest('[data-record]');
    if (!item) { return; }
    location.href = 'flow_detail.php?record_id=' + item.getAttribute('data-record') +
      '&member_id=' + item.getAttribute('data-member');
  });

  $('btnBatch').addEventListener('click', function () {
    batchMode = !batchMode;
    checked = {};
    this.textContent = batchMode ? '完成' : '批量删除';
    $('batchBar').style.display = batchMode ? 'flex' : 'none';
    render();
  });

  $('btnBatchCancel').addEventListener('click', function () {
    batchMode = false;
    checked = {};
    $('btnBatch').textContent = '批量删除';
    $('batchBar').style.display = 'none';
    render();
  });

  $('btnBatchDelete').addEventListener('click', function () {
    var targets = flows.filter(function (f) { return checked[keyOf(f)]; });
    if (!targets.length) { toast('请先勾选流水'); return; }
    confirmDialog('确定删除选中的 ' + targets.length + ' 条流水吗？删除后不可恢复。', { danger: true, okText: '删除' }).then(function (ok) {
      if (!ok) { return; }
      var i = 0;
      function next() {
        if (i >= targets.length) {
          toast('已删除');
          batchMode = false;
          checked = {};
          $('btnBatch').textContent = '批量删除';
          $('batchBar').style.display = 'none';
          load();
          return;
        }
        var f = targets[i];
        i++;
        apiPost('admin/record_api.php?action=delete', { id: f.record_id, member_id: f.member_id })
          .then(next, next);
      }
      next();
    });
  });

  loadProjects();
  load();
})();
