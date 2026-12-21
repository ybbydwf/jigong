/* 考勤自助查询（免登录 H5） */
(function () {
  'use strict';

  var API = 'admin/query_api.php';

  var ATT_TEXT = {
    full: '整工',
    half_am: '上午',
    half_pm: '下午',
    rest: '休息',
    custom: '自定义'
  };
  var TYPE_TEXT = {
    point: '点工',
    hour: '小时工',
    piece: '计量/件',
    short: '短工'
  };

  var state = {
    phone: '',
    projects: [],
    projectId: 0,
    start: '',
    end: '',
    needCaptcha: false
  };

  /* ---------- 基础工具 ---------- */
  function $(id) { return document.getElementById(id); }

  function esc(str) {
    return String(str == null ? '' : str).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function numText(n) {
    var v = Math.round((Number(n) || 0) * 100) / 100;
    return String(parseFloat(v.toFixed(2)));
  }

  function money(n) { return (Number(n) || 0).toFixed(1); }

  var toastTimer = null;
  function toast(msg) {
    var el = $('toast');
    if (!el) { return; }
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.classList.remove('show'); }, 1800);
  }

  function apiGet(params) {
    var qs = Object.keys(params).map(function (k) {
      return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);
    }).join('&');
    return fetch(API + '?' + qs, { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); });
  }

  function apiPost(action, data) {
    return fetch(API + '?action=' + encodeURIComponent(action), {
      method: 'POST',
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data || {})
    }).then(function (r) { return r.json(); });
  }

  function pad(n) { return n < 10 ? '0' + n : String(n); }

  function fmtDate(d) {
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  }

  /* ---------- 视图切换 ---------- */
  function showLogin() {
    $('viewResult').hidden = true;
    $('viewLogin').hidden = false;
  }

  function showResult(names, phone) {
    $('viewLogin').hidden = true;
    $('viewResult').hidden = false;
    $('userName').textContent = names && names.length ? names.join(' / ') : '工友';
    $('userPhone').textContent = phone || '';
    window.scrollTo(0, 0);
  }

  /* ---------- 密码弹窗 ---------- */
  function openPwdDialog() {
    $('pwdPhone').textContent = '手机号 ' + state.phone;
    $('pwdInput').value = '';
    $('captchaInput').value = '';
    $('pwdErr').textContent = '';
    $('captchaBox').hidden = !state.needCaptcha;
    if (state.needCaptcha) { refreshCaptcha(); }
    $('pwdMask').classList.add('show');
    setTimeout(function () { $('pwdInput').focus(); }, 60);
  }

  function closePwdDialog() {
    $('pwdMask').classList.remove('show');
  }

  function refreshCaptcha() {
    $('captchaImg').src = 'admin/captcha.php?t=' + Date.now();
  }

  function setNeedCaptcha(flag) {
    state.needCaptcha = !!flag;
    if ($('pwdMask').classList.contains('show')) {
      $('captchaBox').hidden = !state.needCaptcha;
      if (state.needCaptcha) { refreshCaptcha(); }
    }
  }

  /* ---------- 验证身份 ---------- */
  function doVerify() {
    var pwd = $('pwdInput').value.trim();
    var cap = $('captchaInput').value.trim();
    if (!pwd) { $('pwdErr').textContent = '请输入身份证后六位'; return; }
    if (state.needCaptcha && !cap) { $('pwdErr').textContent = '请输入验证码'; return; }

    var ok = $('pwdOk');
    ok.disabled = true;
    ok.textContent = '验证中...';

    apiPost('verify', { phone: state.phone, pwd: pwd, captcha: cap })
      .then(function (res) {
        ok.disabled = false;
        ok.textContent = '验证并查询';
        var d = res.data || {};
        if (res.code !== 0) {
          $('pwdErr').textContent = res.msg || '验证失败';
          if (d.lock_left > 0) { closePwdDialog(); toast(res.msg); }
          setNeedCaptcha(d.need_captcha);
          $('pwdInput').value = '';
          $('captchaInput').value = '';
          if (state.needCaptcha) { refreshCaptcha(); }
          return;
        }
        state.projects = d.projects || [];
        state.projectId = 0;
        closePwdDialog();
        renderProjects();
        showResult(d.names, d.phone);
        setRange('month');
        loadRecords();
      })
      .catch(function () {
        ok.disabled = false;
        ok.textContent = '验证并查询';
        $('pwdErr').textContent = '网络异常，请重试';
      });
  }

  /* ---------- 筛选 ---------- */
  function renderProjects() {
    var sel = $('projectSel');
    var html = '<option value="0">全部项目</option>';
    state.projects.forEach(function (p) {
      html += '<option value="' + (Number(p.id) || 0) + '">' + esc(p.name) + '</option>';
    });
    sel.innerHTML = html;
    sel.value = String(state.projectId);
  }

  function setRange(kind) {
    var now = new Date();
    var s, e;
    if (kind === 'month') {
      s = new Date(now.getFullYear(), now.getMonth(), 1);
      e = now;
    } else if (kind === 'last') {
      s = new Date(now.getFullYear(), now.getMonth() - 1, 1);
      e = new Date(now.getFullYear(), now.getMonth(), 0);
    } else if (kind === '30') {
      e = now;
      s = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 29);
    } else {
      s = new Date(now.getFullYear(), now.getMonth() - 2, 1);
      e = now;
    }
    $('startInput').value = fmtDate(s);
    $('endInput').value = fmtDate(e);
    markChip(kind);
  }

  function markChip(kind) {
    var chips = document.querySelectorAll('#quickBar .q-chip');
    Array.prototype.forEach.call(chips, function (c) {
      c.classList.toggle('active', c.getAttribute('data-range') === kind);
    });
  }

  /* ---------- 渲染汇总 ---------- */
  function renderSummary(s) {
    var unpaid = Number(s.unpaid) || 0;
    var html = '';
    html += '<div class="q-sum-item"><div class="q-sum-label">出勤天数</div>' +
            '<div class="q-sum-value">' + numText(s.work_days) + '<small>天</small></div></div>';
    html += '<div class="q-sum-item"><div class="q-sum-label">合计工数</div>' +
            '<div class="q-sum-value">' + numText(s.qty) + '<small>个工</small></div></div>';
    html += '<div class="q-sum-item"><div class="q-sum-label">加班</div>' +
            '<div class="q-sum-value">' + numText(s.overtime) + '<small>小时</small></div></div>';
    html += '<div class="q-sum-item"><div class="q-sum-label">其他费用</div>' +
            '<div class="q-sum-value">' + money(s.fee) + '<small>元</small></div></div>';
    html += '<div class="q-sum-item money wide"><div class="q-sum-label">应得工资（工钱 + 其他费用）</div>' +
            '<div class="q-sum-value">' + money(s.earn) + '<small>元</small></div></div>';
    html += '<div class="q-sum-item paid"><div class="q-sum-label">已付款</div>' +
            '<div class="q-sum-value">' + money(s.paid) + '<small>元</small></div></div>';
    html += '<div class="q-sum-item unpaid"><div class="q-sum-label">' +
            (unpaid >= 0 ? '未付款' : '多付') + '</div>' +
            '<div class="q-sum-value">' + money(Math.abs(unpaid)) + '<small>元</small></div></div>';
    $('summaryBox').innerHTML = html;
  }

  /* ---------- 渲染考勤明细 ---------- */
  function renderItem(it) {
    var att = ATT_TEXT[it.attendance] || '记工';
    var type = TYPE_TEXT[it.work_type] || '';
    var meta = '<span>出勤 <b>' + esc(att) + '</b></span>';
    if (it.qty > 0) { meta += '<span>工数 <b>' + numText(it.qty) + '</b></span>'; }
    if (it.overtime > 0) { meta += '<span>加班 <b>' + numText(it.overtime) + '</b> 小时</span>'; }
    if (it.work_type === 'piece' && it.piece_content) {
      meta += '<span>' + esc(it.piece_content) + ' <b>' + numText(it.piece_qty) + '</b> × ' +
              numText(it.piece_price) + ' 元</span>';
    }
    var html = '<div class="q-item">';
    html += '<div class="q-item-top">';
    html += '<span class="q-tag">' + esc(att) + '</span>';
    if (type && type !== '点工') { html += '<span class="q-tag gray">' + esc(type) + '</span>'; }
    html += '<span class="q-item-proj">' + esc(it.project) + '</span>';
    html += '<span class="q-item-amt">' + money(it.amount) + ' 元</span>';
    html += '</div>';
    html += '<div class="q-item-meta">' + meta + '</div>';
    if (it.remark) { html += '<div class="q-item-remark">备注：' + esc(it.remark) + '</div>'; }
    html += '</div>';
    return html;
  }

  function renderDays(list) {
    var box = $('attList');
    $('listCount').textContent = list.length ? '共 ' + list.length + ' 天' : '';
    if (!list.length) {
      box.innerHTML = '<div class="q-empty">所选项目与日期区间内没有考勤记录</div>';
      return;
    }
    var html = '';
    list.forEach(function (d) {
      html += '<div class="q-day">';
      html += '<div class="q-day-head">';
      html += '<span class="q-day-date">' + esc(d.date) + '</span>';
      html += '<span class="q-day-week">星期' + esc(d.weekday) + '</span>';
      html += '<span class="q-day-total">' + money(d.day_amount) + ' 元</span>';
      html += '</div>';
      d.items.forEach(function (it) { html += renderItem(it); });
      (d.fees || []).forEach(function (f) {
        html += '<div class="q-fee"><span>其他费用 · ' + esc(f.title) + '</span><b>' + money(f.amount) + ' 元</b></div>';
      });
      html += '</div>';
    });
    box.innerHTML = html;
  }

  /* ---------- 渲染付款 ---------- */
  function renderPays(pays) {
    var box = $('payList');
    $('payCount').textContent = pays.length ? '共 ' + pays.length + ' 笔' : '';
    if (!pays.length) {
      box.innerHTML = '<div class="q-empty">所选项目与日期区间内没有付款记录</div>';
      return;
    }
    var html = '';
    pays.forEach(function (p) {
      html += '<div class="q-pay">';
      html += '<div class="q-pay-main">';
      html += '<div class="q-pay-title">' + esc(p.item || '付款') + ' · ' + esc(p.project) + '</div>';
      html += '<div class="q-pay-sub">' + esc(p.date) + ' · ' + esc(p.method || '—');
      if (p.remark) { html += ' · ' + esc(p.remark); }
      html += '</div></div>';
      html += '<div class="q-pay-amt">+' + money(p.amount) + ' 元</div>';
      html += '</div>';
    });
    box.innerHTML = html;
  }

  /* ---------- 加载数据 ---------- */
  function loadRecords() {
    var start = $('startInput').value;
    var end = $('endInput').value;
    if (!start || !end) { toast('请选择起止日期'); return; }
    if (start > end) { toast('开始日期不能晚于结束日期'); return; }

    state.start = start;
    state.end = end;
    state.projectId = Number($('projectSel').value) || 0;

    $('summaryBox').innerHTML = '<div class="q-loading" style="grid-column:1/-1">加载中...</div>';
    $('attList').innerHTML = '<div class="q-loading">加载中...</div>';
    $('payList').innerHTML = '<div class="q-loading">加载中...</div>';
    $('listCount').textContent = '';
    $('payCount').textContent = '';

    apiGet({
      action: 'records',
      start: start,
      end: end,
      project_id: state.projectId
    }).then(function (res) {
      if (res.code === 2) {
        showLogin();
        toast('验证已过期，请重新验证');
        return;
      }
      if (res.code !== 0) {
        $('attList').innerHTML = '<div class="q-empty">' + esc(res.msg || '加载失败') + '</div>';
        $('payList').innerHTML = '';
        $('summaryBox').innerHTML = '';
        return;
      }
      var d = res.data || {};
      if (d.projects) {
        state.projects = d.projects;
        var keep = state.projectId;
        renderProjects();
        $('projectSel').value = String(keep);
      }
      renderSummary(d.summary || {});
      renderDays(d.list || []);
      renderPays(d.pays || []);
    }).catch(function () {
      $('attList').innerHTML = '<div class="q-empty">网络异常，请重试</div>';
      $('payList').innerHTML = '';
      $('summaryBox').innerHTML = '';
    });
  }

  /* ---------- 事件绑定 ---------- */
  function bind() {
    $('btnQuery').addEventListener('click', function () {
      var phone = $('phoneInput').value.replace(/\s+/g, '');
      if (!/^\d{11}$/.test(phone)) { toast('请输入 11 位手机号'); $('phoneInput').focus(); return; }
      state.phone = phone;
      openPwdDialog();
    });

    $('phoneInput').addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); $('btnQuery').click(); }
    });

    $('pwdOk').addEventListener('click', doVerify);
    $('pwdCancel').addEventListener('click', closePwdDialog);
    $('pwdInput').addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); doVerify(); }
    });
    $('captchaInput').addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); doVerify(); }
    });
    $('captchaImg').addEventListener('click', refreshCaptcha);
    $('pwdMask').addEventListener('click', function (e) {
      if (e.target === this) { closePwdDialog(); }
    });

    $('btnSearch').addEventListener('click', function () {
      markChip('');
      loadRecords();
    });
    $('projectSel').addEventListener('change', function () {
      markChip('');
      loadRecords();
    });
    $('startInput').addEventListener('change', function () {
      markChip('');
      var s = $('startInput').value;
      if (s && $('endInput').value && s > $('endInput').value) { $('endInput').value = s; }
      loadRecords();
    });
    $('endInput').addEventListener('change', function () {
      markChip('');
      var e = $('endInput').value;
      if (e && $('startInput').value && e < $('startInput').value) { $('startInput').value = e; }
      loadRecords();
    });

    $('quickBar').addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('.q-chip') : null;
      if (!btn) { return; }
      setRange(btn.getAttribute('data-range'));
      loadRecords();
    });

    $('btnLogout').addEventListener('click', function () {
      apiPost('logout', {}).then(function () {
        state.phone = '';
        state.projects = [];
        $('phoneInput').value = '';
        showLogin();
      }).catch(function () { showLogin(); });
    });
  }

  /* ---------- 启动 ---------- */
  function init() {
    bind();
    apiGet({ action: 'init' }).then(function (res) {
      var d = (res && res.data) || {};
      setNeedCaptcha(d.need_captcha);
      if (d.lock_left > 0) {
        toast('查询已锁定，请稍后再试');
      }
      // 会话仍有效时直接恢复结果视图，避免刷新后重复验证
      if (d.authed) {
        state.phone = d.phone || '';
        state.projects = d.projects || [];
        state.projectId = 0;
        renderProjects();
        showResult(d.names, d.phone);
        setRange('month');
        loadRecords();
      }
    }).catch(function () { /* 忽略，交由后续请求处理 */ });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
