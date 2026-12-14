/* 首页：工钱总览 + 项目账目 */
(function () {
  'use strict';

  var projects = window.HOME_PROJECTS || [];
  var KEY = 'jg_home_projects';
  var selected = {};

  try {
    var saved = JSON.parse(localStorage.getItem(KEY) || 'null');
    if (saved && typeof saved === 'object') {
      selected = saved;
    } else {
      projects.forEach(function (p) { selected[p.id] = true; });
    }
  } catch (e) {
    projects.forEach(function (p) { selected[p.id] = true; });
  }
  // 新项目默认勾选
  projects.forEach(function (p) {
    if (selected[p.id] === undefined) { selected[p.id] = true; }
  });

  /* 金额：千分位，最多两位小数，去掉多余的 0 */
  function fmt(n) {
    var v = Math.round((Number(n) || 0) * 100) / 100;
    var s = Math.abs(v).toFixed(2);
    if (s.indexOf('.') > -1) {
      s = s.replace(/0+$/, '').replace(/\.$/, '');
    }
    var parts = s.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return (v < 0 ? '-' : '') + parts.join('.');
  }

  function pickedCount() {
    var n = 0;
    projects.forEach(function (p) { if (selected[p.id]) { n++; } });
    return n;
  }

  function save() {
    try { localStorage.setItem(KEY, JSON.stringify(selected)); } catch (err) {}
  }

  function renderProjects() {
    var box = $('homeProjects');
    if (!projects.length) {
      box.innerHTML = '<p class="ledger-empty">还没有项目。<a href="project.php">去项目管理建一个</a>，建好之后这里会列出每个项目的工钱。</p>';
      return;
    }

    var html = '<div class="lrow lrow-head">' +
      '<span>项目</span><span>累计工钱</span><span>已付</span><span>未付</span>' +
      '</div>';

    html += projects.map(function (p) {
      var earn = Number(p.earn) || 0;
      var paid = Number(p.paid) || 0;
      var unpaid = Math.max(0, earn - paid);
      var pct = earn > 0 ? Math.min(100, Math.max(0, paid / earn * 100)) : 0;

      return '<label class="lrow">' +
        '<span class="lrow-pick">' +
          '<span class="chk"><input type="checkbox" data-id="' + p.id + '"' + (selected[p.id] ? ' checked' : '') + '><span class="box"></span></span>' +
          '<span class="lrow-name"><b>' + escapeHtml(p.name) + '</b>' +
            '<span class="lrow-bar' + (earn > 0 ? '' : ' is-empty') + '"><i style="width:' + pct.toFixed(1) + '%"></i></span>' +
          '</span>' +
        '</span>' +
        '<span class="lrow-nums">' +
          '<span class="lrow-num" data-label="累计">' + fmt(earn) + '</span>' +
          '<span class="lrow-num" data-label="已付">' + fmt(paid) + '</span>' +
          '<span class="lrow-num' + (unpaid > 0 ? ' is-unpaid' : '') + '" data-label="未付">' + fmt(unpaid) + '</span>' +
        '</span>' +
      '</label>';
    }).join('');

    box.innerHTML = html;
  }

  function renderSum() {
    var earn = 0;
    var paid = 0;
    projects.forEach(function (p) {
      if (!selected[p.id]) { return; }
      earn += Number(p.earn) || 0;
      paid += Number(p.paid) || 0;
    });
    var unpaid = Math.max(0, earn - paid);
    var pct = earn > 0 ? Math.min(100, Math.max(0, paid / earn * 100)) : 0;
    var picked = pickedCount();

    $('pieTotal').textContent = fmt(earn);
    $('piePaid').textContent = fmt(paid);
    $('pieUnpaid').textContent = fmt(unpaid);
    $('ledgerFill').style.width = pct.toFixed(1) + '%';
    $('ledgerScope').textContent = projects.length
      ? '已选 ' + picked + ' / ' + projects.length + ' 个项目'
      : '';

    var all = $('btnAllProjects');
    if (all) {
      all.textContent = (projects.length && picked === projects.length) ? '取消全选' : '全选';
    }
  }

  renderProjects();
  renderSum();

  $('homeProjects').addEventListener('change', function (e) {
    var input = e.target;
    if (!input || input.tagName !== 'INPUT') { return; }
    selected[input.getAttribute('data-id')] = input.checked;
    save();
    renderSum();
  });

  $('btnAllProjects').addEventListener('click', function () {
    if (!projects.length) { return; }
    var turnOn = pickedCount() !== projects.length;
    projects.forEach(function (p) { selected[p.id] = turnOn; });
    save();
    renderProjects();
    renderSum();
  });

  $('btnShare').addEventListener('click', function () {
    var total = $('pieTotal').textContent;
    var text = '我在用「记工」记账，累计工钱 ' + total + ' 元，一目了然。';
    if (navigator.share) {
      navigator.share({ title: '记工', text: text }).catch(function () {});
    } else if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(function () { toast('已复制，去粘贴分享吧'); });
    } else {
      toast(text);
    }
  });
})();
