/* 付款 / 对账 / 考勤表 */
(function () {
  'use strict';

  var page = document.body.getAttribute('data-page');

  function numText(n) {
    var v = Number(n) || 0;
    return String(Math.round(v * 100) / 100);
  }

  /* ================= 付款 ================= */
  if (page === 'payment') {
    var by = 'worker';
    var keyword = '';
    var treeRows = [];
    var recordRows = [];
    var expanded = {};
    var payTarget = null;
    var detailId = 0;
    var builtinItems = ['工资', '生活费', '补贴', '奖励', '其他'];
    var customItems = [];
    var selectedItem = '工资';
    var methods = ['微信', '支付宝', '银行转账', '支票', '现金', '其他'];
    var selectedMethod = '银行转账';

    try { customItems = JSON.parse(localStorage.getItem('jg_pay_items') || '[]'); } catch (e) { customItems = []; }
    function saveCustom() { try { localStorage.setItem('jg_pay_items', JSON.stringify(customItems)); } catch (e) {} }

    function loadPay() {
      if (by === 'records') {
        apiGet('admin/stat_api.php?action=payment_records').then(function (res) {
          recordRows = (res.code === 0 && res.data) || [];
          var total = 0;
          recordRows.forEach(function (r) { total += Number(r.amount) || 0; });
          $('payTotal').textContent = money(total);
          $('payLabel').textContent = '已付合计';
          renderRecords();
        });
        return;
      }
      apiGet('admin/stat_api.php?action=payment_tree').then(function (res) {
        if (res.code !== 0) { toast(res.msg || '加载失败'); return; }
        treeRows = (res.data && res.data.rows) || [];
        $('payTotal').textContent = money((res.data && res.data.total_unpaid) || 0);
        $('payLabel').textContent = '未付';
        renderTree();
      });
    }

    function matchKeyword(r) {
      if (!keyword) { return true; }
      return (r.member_name || '').toLowerCase().indexOf(keyword) !== -1 ||
        (r.member_phone || '').indexOf(keyword) !== -1 ||
        (r.project_name || '').toLowerCase().indexOf(keyword) !== -1;
    }

    function groupRows() {
      var groups = [];
      var map = {};
      treeRows.forEach(function (r) {
        if (by === 'project' && r.project_id === 0) { return; }
        if (!matchKeyword(r)) { return; }
        var key = by === 'project' ? ('p' + r.project_id) : ('m' + r.member_id);
        if (!map[key]) {
          map[key] = { key: key, name: by === 'project' ? r.project_name : r.member_name, rows: [] };
          groups.push(map[key]);
        }
        map[key].rows.push(r);
      });
      return groups;
    }

    function renderTree() {
      var groups = groupRows();
      if (!groups.length) {
        $('payList').innerHTML = '';
        $('payEmpty').textContent = keyword ? '没有找到匹配的人员' : '暂无数据';
        $('payEmpty').style.display = '';
        return;
      }
      $('payEmpty').style.display = 'none';
      $('payList').innerHTML = groups.map(function (g) {
        var earn = 0, paid = 0, unpaid = 0;
        g.rows.forEach(function (r) { earn += r.earn; paid += r.paid; unpaid += r.unpaid; });
        var open = !!expanded[g.key];
        var html = '<div class="pay-group">' +
          '<div class="pay-group-head" data-toggle="' + g.key + '">' +
            '<div class="g-main"><div class="g-name">' + escapeHtml(g.name) + '</div>' +
            '<div class="g-sub">工钱 ' + money(earn) + ' · 已付 ' + money(paid) + '</div></div>' +
            '<div class="g-right">' + money(unpaid) + '<small>未付</small></div>' +
            '<span class="g-arrow">' + (open ? '▴' : '▾') + '</span>' +
          '</div>';
        if (open) {
          g.rows.forEach(function (r) {
            var childName = by === 'project' ? r.member_name : r.project_name;
            var tail = '';
            if (r.unpaid > 0.005) {
              tail = '<div class="pay-btns">' +
                '<button type="button" data-partial="1" data-member="' + r.member_id + '" data-project="' + r.project_id +
                  '" data-name="' + escapeHtml(r.member_name) + '" data-pname="' + escapeHtml(r.project_name) + '" data-unpaid="' + r.unpaid + '">部分付/借支</button>' +
                '<button type="button" class="solid" data-full="1" data-member="' + r.member_id + '" data-project="' + r.project_id +
                  '" data-name="' + escapeHtml(r.member_name) + '" data-pname="' + escapeHtml(r.project_name) + '" data-unpaid="' + r.unpaid + '">全结清</button>' +
              '</div>';
            } else if (r.unpaid < -0.005) {
              tail = '<div class="c-paid over">多付 ' + money(-r.unpaid) + '</div>';
            } else {
              tail = '<div class="c-paid">已结清</div>';
            }
            html += '<div class="pay-child">' +
              '<div class="c-main"><div class="c-name">' + escapeHtml(childName) + '</div>' +
              '<div class="c-sub">工钱 ' + money(r.earn) + ' · 已付 ' + money(r.paid) + ' · 未付 ' + money(r.unpaid) + '</div></div>' +
              tail +
            '</div>';
          });
        }
        html += '</div>';
        return html;
      }).join('');
    }

    function renderRecords() {
      var shown = recordRows.filter(matchKeyword);
      if (!shown.length) {
        $('payList').innerHTML = '';
        $('payEmpty').textContent = keyword ? '没有找到匹配的记录' : '暂无数据';
        $('payEmpty').style.display = '';
        return;
      }
      $('payEmpty').style.display = 'none';
      $('payList').innerHTML = shown.map(function (r) {
        var sub = [r.pay_date, r.project_name || '未选项目', r.pay_method, r.remark].filter(Boolean).join(' · ');
        return '<div class="stat-row" data-pay="' + r.id + '">' +
          '<div class="s-main"><div class="s-name">' + escapeHtml(r.member_name || '') +
            ' <span class="pay-tag">' + escapeHtml(r.item_name || '工资') + '</span></div>' +
          '<div class="s-sub">' + escapeHtml(sub) + '</div></div>' +
          '<div class="s-right"><b>' + money(r.amount) + '</b>已付</div>' +
        '</div>';
      }).join('');
    }

    $('payTabs').addEventListener('click', function (e) {
      var tab = e.target.closest('[data-by]');
      if (!tab) { return; }
      by = tab.getAttribute('data-by');
      expanded = {};
      Array.prototype.forEach.call($('payTabs').children, function (b) { b.classList.remove('active'); });
      tab.classList.add('active');
      loadPay();
    });

    $('paySearch').addEventListener('input', function (e) {
      keyword = e.target.value.trim().toLowerCase();
      if (by === 'records') { renderRecords(); } else { renderTree(); }
    });

    $('payList').addEventListener('click', function (e) {
      var btn = e.target.closest('[data-partial],[data-full]');
      if (btn) {
        payTarget = {
          memberId: Number(btn.getAttribute('data-member')),
          memberName: btn.getAttribute('data-name'),
          projectId: Number(btn.getAttribute('data-project')),
          projectName: btn.getAttribute('data-pname'),
          unpaid: Number(btn.getAttribute('data-unpaid'))
        };
        openPay(btn.hasAttribute('data-full'));
        return;
      }
      var head = e.target.closest('[data-toggle]');
      if (head) {
        var k = head.getAttribute('data-toggle');
        expanded[k] = !expanded[k];
        renderTree();
        return;
      }
      var row = e.target.closest('[data-pay]');
      if (row) { openPayDetail(Number(row.getAttribute('data-pay'))); }
    });

    function openPay(full) {
      $('payTitle').textContent = payTarget.memberName + (payTarget.projectId > 0 ? ' · ' + payTarget.projectName : '');
      $('payHint').textContent = '当前未付 ' + money(payTarget.unpaid) + ' 元';
      $('payAmount').value = full ? payTarget.unpaid.toFixed(2) : '';
      $('payDate').value = new Date().toISOString().slice(0, 10);
      $('payRemark').value = '';
      selectedItem = '工资';
      selectedMethod = '银行转账';
      $('itemAddRow').style.display = 'none';
      renderChips();
      openSheet('sheetPay');
      setTimeout(function () { if (!full) { $('payAmount').focus(); } }, 100);
    }

    function renderChips() {
      var items = builtinItems.concat(customItems);
      $('itemChips').innerHTML = items.map(function (n) {
        return '<button type="button" class="chip' + (n === selectedItem ? ' on' : '') + '" data-item="' + escapeHtml(n) + '">' + escapeHtml(n) + '</button>';
      }).join('');
      $('methodChips').innerHTML = methods.map(function (n) {
        return '<button type="button" class="chip' + (n === selectedMethod ? ' on' : '') + '" data-method="' + escapeHtml(n) + '">' + escapeHtml(n) + '</button>';
      }).join('');
    }

    $('itemChips').addEventListener('click', function (e) {
      var chip = e.target.closest('[data-item]');
      if (!chip) { return; }
      selectedItem = chip.getAttribute('data-item');
      renderChips();
    });
    $('methodChips').addEventListener('click', function (e) {
      var chip = e.target.closest('[data-method]');
      if (!chip) { return; }
      selectedMethod = chip.getAttribute('data-method');
      renderChips();
    });
    $('btnItemAdd').addEventListener('click', function () {
      $('itemAddRow').style.display = 'flex';
      $('itemNew').value = '';
      $('itemNew').focus();
    });
    function addCustomItem() {
      var name = $('itemNew').value.trim();
      if (!name) { toast('请输入名目'); return; }
      if (builtinItems.indexOf(name) === -1 && customItems.indexOf(name) === -1) {
        customItems.push(name);
        saveCustom();
      }
      selectedItem = name;
      $('itemAddRow').style.display = 'none';
      renderChips();
    }
    $('itemNewOk').addEventListener('click', addCustomItem);
    $('itemNew').addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); addCustomItem(); }
    });
    $('btnItemDel').addEventListener('click', function () {
      var idx = customItems.indexOf(selectedItem);
      if (idx === -1) { toast('系统名目不能删除'); return; }
      customItems.splice(idx, 1);
      saveCustom();
      selectedItem = '工资';
      renderChips();
      toast('已删除名目');
    });

    $('btnPayOk').addEventListener('click', function () {
      if (!payTarget) { return; }
      var amount = parseFloat($('payAmount').value);
      if (isNaN(amount) || amount <= 0) { toast('请输入付款金额'); return; }
      if (amount > payTarget.unpaid + 0.005) {
        toast('付款金额不能超过未付 ' + money(payTarget.unpaid) + ' 元');
        return;
      }
      $('btnPayOk').disabled = true;
      apiPost('admin/stat_api.php?action=payment_add', {
        member_id: payTarget.memberId,
        project_id: payTarget.projectId,
        amount: amount,
        pay_date: $('payDate').value,
        item_name: selectedItem,
        pay_method: selectedMethod,
        remark: $('payRemark').value.trim()
      }).then(function (res) {
        $('btnPayOk').disabled = false;
        if (res.code !== 0) { toast(res.msg || '付款失败'); return; }
        closeSheet('sheetPay');
        toast('付款成功');
        loadPay();
      }, function () { $('btnPayOk').disabled = false; });
    });

    function openPayDetail(id) {
      var r = recordRows.filter(function (x) { return Number(x.id) === id; })[0];
      if (!r) { return; }
      detailId = id;
      var rows = [
        ['金额', money(r.amount) + ' 元'],
        ['姓名', r.member_name || ''],
        ['项目', r.project_name || '未选项目'],
        ['日期', r.pay_date],
        ['名目', r.item_name || '工资'],
        ['方式', r.pay_method || ''],
        ['备注', r.remark || '无'],
        ['记录时间', r.created_at || '']
      ];
      $('payDetailBody').innerHTML = rows.map(function (x) {
        return '<div class="pay-detail-row"><span>' + escapeHtml(x[0]) + '</span><b>' + escapeHtml(String(x[1])) + '</b></div>';
      }).join('');
      openSheet('sheetPayDetail');
    }

    $('btnPayDel').addEventListener('click', function () {
      if (!detailId) { return; }
      confirmDialog('确定删除这条付款记录吗？删除后未付金额会相应增加。', { danger: true, okText: '删除' }).then(function (ok) {
        if (!ok) { return; }
        apiPost('admin/stat_api.php?action=payment_delete', { id: detailId }).then(function () {
          closeSheet('sheetPayDetail');
          toast('已删除');
          loadPay();
        });
      });
    });

    window.onFieldEnterLast = function () { $('btnPayOk').click(); };
    loadPay();
  }

  /* ================= 对账 ================= */
  if (page === 'reconcile') {
    var recProjectId = 0;
    var recProjects = [];
    var recRows = [];

    function renderRecSum(rows) {
      var qty = 0, earn = 0, paid = 0;
      rows.forEach(function (r) {
        qty += Number(r.qty) || 0;
        earn += Number(r.earn) || 0;
        paid += Number(r.paid) || 0;
      });
      var left = earn - paid;
      $('recSumQty').textContent = numText(qty);
      $('recSumEarn').textContent = money(earn);
      $('recSumPay').textContent = money(paid);
      $('recSumLeft').textContent = money(left);
      $('recSumLeft').classList.toggle('neg', left < 0);
    }

    function renderRecList() {
      var kw = ($('recSearchInput').value || '').trim().toLowerCase();
      var rows = recRows;
      if (kw) {
        rows = rows.filter(function (r) {
          return String(r.name || '').toLowerCase().indexOf(kw) !== -1 ||
                 String(r.sub || '').indexOf(kw) !== -1;
        });
      }
      if (!rows.length) {
        $('recList').innerHTML = '';
        $('recEmpty').textContent = kw ? '没有匹配的成员' : '暂无数据';
        $('recEmpty').style.display = '';
        return;
      }
      $('recEmpty').style.display = 'none';
      var projName = ($('recProjName').textContent || '').trim();
      var hasProj = projName && projName !== '所有项目';
      $('recList').innerHTML = rows.map(function (r) {
        var phone = String(r.sub || '').trim();
        var phoneHtml = phone
          ? '<a class="s-sub s-tel" href="tel:' + escapeHtml(phone) + '">' + escapeHtml(phone) + '</a>'
          : '';
        var parts = [];
        if (hasProj) { parts.push(escapeHtml(projName)); }
        parts.push('工天 ' + numText(r.qty));
        parts.push('工钱 ' + money(r.earn));
        parts.push('已付 ' + money(r.paid));
        return '<div class="stat-row" data-mid="' + r.id + '">' +
          '<div class="s-main">' +
            '<div class="s-name">' + escapeHtml(r.name) + '</div>' +
            phoneHtml +
            '<div class="s-meta">' + parts.join(' · ') + '</div>' +
          '</div>' +
          '<div class="s-right"><b>' + money(r.unpaid) + '</b>未付</div>' +
        '</div>';
      }).join('');
    }

    function loadRec() {
      apiGet('admin/stat_api.php?action=reconcile&by=member&project_id=' + recProjectId).then(function (res) {
        recRows = (res.code === 0 && res.data) || [];
        renderRecSum(recRows);
        renderRecList();
      });
    }

    function renderRecProjPop() {
      var list = [{ id: 0, name: '所有项目' }].concat(recProjects);
      $('recProjPop').innerHTML = list.map(function (p) {
        var active = Number(p.id) === recProjectId ? ' active' : '';
        return '<div class="proj-item' + active + '" data-pid="' + p.id + '">' + escapeHtml(p.name) + '</div>';
      }).join('');
    }

    function loadRecProjects() {
      apiGet('admin/project_api.php?action=list').then(function (res) {
        if (res.code !== 0) { return; }
        recProjects = res.data || [];
        renderRecProjPop();
      });
    }

    $('recProjBtn').addEventListener('click', function (e) {
      e.stopPropagation();
      $('recProjPop').classList.toggle('show');
    });

    $('recProjPop').addEventListener('click', function (e) {
      var item = e.target.closest('.proj-item');
      if (!item) { return; }
      recProjectId = Number(item.getAttribute('data-pid')) || 0;
      $('recProjName').textContent = item.textContent;
      $('recProjPop').classList.remove('show');
      renderRecProjPop();
      loadRec();
    });

    document.addEventListener('click', function () {
      $('recProjPop').classList.remove('show');
    });

    $('recList').addEventListener('click', function (e) {
      // 点电话只拨号，不进详情
      if (e.target.closest('.s-tel')) { return; }
      var row = e.target.closest('[data-mid]');
      if (!row) { return; }
      location.href = 'reconcile_detail.php?member_id=' + row.getAttribute('data-mid') + '&project_id=' + recProjectId;
    });

    $('recSearchInput').addEventListener('input', renderRecList);

    loadRecProjects();
    loadRec();
  }

  /* ================= 考勤表 ================= */
  if (page === 'attendance') {
    var attProjectId = 0;
    var attProjects = [];

    function pad2(n) {
      return n < 10 ? '0' + n : String(n);
    }

    function initDates() {
      var now = new Date();
      var y = now.getFullYear();
      var m = now.getMonth();
      $('startInput').value = y + '-' + pad2(m + 1) + '-01';
      var last = new Date(y, m + 1, 0).getDate();
      $('endInput').value = y + '-' + pad2(m + 1) + '-' + pad2(last);
    }

    function loadAttProjects() {
      apiGet('admin/project_api.php?action=list').then(function (res) {
        if (res.code !== 0) { return; }
        attProjects = res.data || [];
        renderProjPop();
      });
    }

    function renderProjPop() {
      var pop = $('projPop');
      if (!pop) { return; }
      var list = [{ id: 0, name: '所有项目' }].concat(attProjects);
      pop.innerHTML = list.map(function (p) {
        var active = Number(p.id) === attProjectId ? ' active' : '';
        return '<div class="proj-item' + active + '" data-pid="' + p.id + '" data-pname="' + escapeHtml(p.name) + '">' + escapeHtml(p.name) + '</div>';
      }).join('');
    }

    function closeProjPop() {
      var pop = $('projPop');
      if (pop) { pop.classList.remove('show'); }
    }

    function cellText(q, ot) {
      q = Number(q) || 0;
      ot = Number(ot) || 0;
      if (q <= 0 && ot <= 0) { return ''; }
      var s = q > 0 ? numText(q) + '工' : '';
      if (ot > 0) { s += '+' + numText(ot); }
      return s;
    }

    function sumText(q, ot) {
      var s = '正:' + numText(q) + '工';
      if (Number(ot) > 0) { s += ' 加' + numText(ot); }
      return s;
    }

    function cellHtml(c) {
      var t = c ? cellText(c.q, c.ot) : '';
      return t ? '<span class="att-sum">' + t + '</span>' : '<span class="att-empty">-</span>';
    }

    function loadAtt() {
      var start = $('startInput').value;
      var end = $('endInput').value;
      if (!start || !end) { return; }
      if (start > end) { toast('开始日期不能晚于结束日期'); return; }
      apiGet('admin/stat_api.php?action=attendance&start=' + encodeURIComponent(start) + '&end=' + encodeURIComponent(end) + '&project_id=' + attProjectId).then(function (res) {
        if (res.code !== 0) { toast(res.msg || '加载失败'); return; }
        var d = res.data;
        var dates = d.dates || [];
        var days = dates.length;
        var html = '<thead><tr><th class="name-col">成员</th><th>类型</th><th>汇总</th>';
        dates.forEach(function (x) {
          html += '<th>' + escapeHtml(x.label) + '</th>';
        });
        html += '</tr></thead><tbody>';

        var memberRows = d.members || [];
        memberRows.forEach(function (m) {
          var pay = Number(m.pay_amount) || 0;
          var span = pay > 0 ? ' rowspan="2"' : '';
          html += '<tr><td class="name-col"' + span + '>' + escapeHtml(m.name) + '</td><td>点工</td>' +
            '<td><span class="att-sum">' + sumText(m.sum_q, m.sum_ot) + '</span></td>';
          (m.cells || []).forEach(function (c) {
            html += '<td>' + cellHtml(c) + '</td>';
          });
          html += '</tr>';
          if (pay > 0) {
            html += '<tr><td>付款</td><td><span class="att-pay">' + numText(pay) + '元</span></td>';
            for (var k = 0; k < days; k++) { html += '<td></td>'; }
            html += '</tr>';
          }
        });

        var totals = d.totals || [];
        var tq = 0, tot = 0;
        totals.forEach(function (t) { tq += Number(t.q) || 0; tot += Number(t.ot) || 0; });
        var payTotal = Number(d.pay_total) || 0;
        var tspan = payTotal > 0 ? ' rowspan="2"' : '';
        html += '<tr><td class="name-col"' + tspan + '>合计</td><td>点工</td><td><span class="att-sum">' + sumText(tq, tot) + '</span></td>';
        totals.forEach(function (t) {
          html += '<td>' + cellHtml(t) + '</td>';
        });
        html += '</tr>';
        if (payTotal > 0) {
          html += '<tr><td>付款</td><td><span class="att-pay">' + numText(payTotal) + '元</span></td>';
          for (var k3 = 0; k3 < days; k3++) { html += '<td></td>'; }
          html += '</tr>';
        }
        html += '</tbody>';
        $('attTable').innerHTML = html;
      });
    }

    $('startInput').addEventListener('change', loadAtt);
    $('endInput').addEventListener('change', loadAtt);

    $('projBtn').addEventListener('click', function (e) {
      e.stopPropagation();
      var pop = $('projPop');
      if (pop) { pop.classList.toggle('show'); }
    });
    $('projPop').addEventListener('click', function (e) {
      var item = e.target.closest('.proj-item');
      if (!item) { return; }
      attProjectId = Number(item.getAttribute('data-pid')) || 0;
      $('projName').textContent = item.getAttribute('data-pname') || '所有项目';
      closeProjPop();
      renderProjPop();
      loadAtt();
    });
    document.addEventListener('click', closeProjPop);

    $('btnDownload').addEventListener('click', function () {
      if ($('startInput').value > $('endInput').value) { toast('开始日期不能晚于结束日期'); return; }
      openSheet('sheetDownload');
    });
    $('sheetDownload').addEventListener('click', function (e) {
      var item = e.target.closest('[data-format]');
      if (!item) { return; }
      var fmt = item.getAttribute('data-format');
      var url = 'admin/attendance_export.php?format=' + encodeURIComponent(fmt) +
        '&start=' + encodeURIComponent($('startInput').value) +
        '&end=' + encodeURIComponent($('endInput').value) +
        '&project_id=' + attProjectId;
      closeSheet('sheetDownload');
      location.href = url;
    });

    initDates();
    loadAttProjects();
    loadAtt();
  }

  /* ================= 对账详情 ================= */
  if (page === 'reconcileDetail') {
    var rdIds = window.RD || {};

    function rdType(t) {
      if (t === 'hour') { return '小时工'; }
      if (t === 'piece') { return '计量/件'; }
      if (t === 'short') { return '短工'; }
      return '点工';
    }

    function rdRow(name, sub, amount, isPay) {
      return '<div class="stat-row"><div class="s-main"><div class="s-name">' + name + '</div>' +
        (sub ? '<div class="s-sub">' + sub + '</div>' : '') + '</div>' +
        '<div class="s-right"><b' + (isPay ? ' class="rd-pay-amt"' : '') + '>' + amount + '</b></div></div>';
    }

    apiGet('admin/stat_api.php?action=reconcile_detail&member_id=' + (rdIds.member_id || 0) +
      '&project_id=' + (rdIds.project_id || 0)).then(function (res) {
      if (res.code !== 0) { return; }
      var d = res.data || {};
      var m = d.member || {};
      $('rdName').textContent = m.name || '--';
      var subs = [];
      if (m.job) { subs.push(m.job); }
      if (m.phone) { subs.push(m.phone); }
      $('rdSub').textContent = subs.join(' · ');

      var t = d.totals || {};
      $('rdQty').textContent = numText(t.qty || 0);
      $('rdEarn').textContent = money(t.earn || 0);
      $('rdPay').textContent = money(t.paid || 0);
      var left = Number(t.unpaid) || 0;
      $('rdLeft').textContent = money(left);
      $('rdLeft').classList.toggle('neg', left < 0);

      var works = d.works || [];
      $('rdWorks').innerHTML = works.map(function (x) {
        var qty = numText(x.qty) + (x.work_type === 'hour' ? '小时' : '个工');
        if (Number(x.overtime) > 0) { qty += ' · 加班' + numText(x.overtime); }
        if (x.project) { qty += ' · ' + escapeHtml(x.project); }
        return rdRow(escapeHtml(x.date) + ' · ' + rdType(x.work_type), qty, money(x.amount), false);
      }).join('');
      $('rdWorksEmpty').style.display = works.length ? 'none' : '';

      var exps = d.expenses || [];
      $('rdExpTitle').style.display = exps.length ? '' : 'none';
      $('rdExps').innerHTML = exps.map(function (x) {
        return rdRow(escapeHtml(x.date) + ' · 费用', escapeHtml(x.project || ''), money(x.amount), false);
      }).join('');

      var pays = d.pays || [];
      $('rdPays').innerHTML = pays.map(function (x) {
        var sub = [];
        if (x.project) { sub.push(escapeHtml(x.project)); }
        if (x.method) { sub.push(escapeHtml(x.method)); }
        return rdRow(escapeHtml(x.date) + ' · ' + escapeHtml(x.item || '付款'), sub.join(' · '), '-' + money(x.amount), true);
      }).join('');
      $('rdPaysEmpty').style.display = pays.length ? 'none' : '';
    });
  }
})();
