/* 归档人员：当前不在任何项目里的人。点击卡片进入详细页；支持批量彻底删除 */
(function () {
  'use strict';

  var people = [];
  var keyword = '';
  var pendingIndex = -1;
  var pickMode = window.ARC_PICK === 1;
  var pickProject = window.ARC_PROJECT || 0;
  var selectMode = false;
  var picked = {};
  var avatarColors = ['av-blue', 'av-green', 'av-orange', 'av-purple', 'av-red', 'av-teal'];

  function pickedCount() {
    var n = 0;
    for (var k in picked) {
      if (picked[k]) { n++; }
    }
    return n;
  }

  function syncBar() {
    $('arcBatchBar').style.display = selectMode ? '' : 'none';
    $('arcBatchCount').textContent = '已选 ' + pickedCount() + ' 人';
    $('btnBatch').textContent = selectMode ? '退出批量' : '批量删除';
    var list = visiblePeople();
    var all = list.length > 0 && list.every(function (m) { return !!picked[m.key]; });
    $('btnBatchAll').textContent = all ? '取消全选' : '全选';
  }

  function visiblePeople() {
    var k = keyword.toLowerCase();
    return people.filter(function (m) {
      if (!k) { return true; }
      return (m.name || '').toLowerCase().indexOf(k) !== -1 ||
        (m.phone || '').indexOf(k) !== -1 ||
        (m.jobType || '').toLowerCase().indexOf(k) !== -1;
    });
  }

  function render() {
    var list = visiblePeople();
    if (!list.length) {
      $('arcList').innerHTML = '';
      $('arcEmpty').style.display = '';
      $('arcEmpty').textContent = keyword ? '没有找到匹配的归档人员' : '暂无归档人员';
      syncBar();
      return;
    }
    $('arcEmpty').style.display = 'none';
    $('arcList').innerHTML = list.map(function (m, i) {
      var phone = (m.phone || '').trim();
      var age = Number(m.age) || 0;
      var jobText = m.jobType ? escapeHtml(m.jobType) : '未设工种';
      var on = !!picked[m.key];
      var tick = selectMode
        ? '<span class="arc-tick' + (on ? ' on' : '') + '">' + (on ? '✓' : '') + '</span>'
        : '';
      var action = '';
      if (pickMode && !selectMode) {
        action = '<button class="btn btn-primary btn-sm" type="button" data-i="' + i + '">加入本项目</button>';
      }
      return '<div class="arc-card' + (on ? ' sel' : '') + '" data-card="' + i + '">' +
        '<div class="arc-head">' +
          '<span class="cell-avatar ' + avatarColors[i % avatarColors.length] + '">' + escapeHtml((m.name || '归').slice(0, 1)) + '</span>' +
          '<span class="m-info">' +
            '<span class="m-name">' + escapeHtml(m.name) + tick + '</span>' +
            '<span class="arc-sub">' + (phone ? escapeHtml(phone) : '未填手机号') + '</span>' +
            '<span class="arc-sub">' + jobText + (age ? ' · ' + age + '岁' : '') + '</span>' +
          '</span>' +
        '</div>' +
        action +
      '</div>';
    }).join('');
    syncBar();
  }

  function load() {
    apiGet('admin/member_api.php?action=archived_list').then(function (res) {
      if (res.code !== 0) { toast(res.msg || '加载失败'); return; }
      people = res.data || [];
      picked = {};
      render();
    });
  }

  function goBackToMembers() {
    location.href = 'members.php' + (pickProject > 0 ? '?project_id=' + pickProject : '');
  }

  function restore(key, pid) {
    apiPost('admin/member_api.php?action=restore', { key: key, project_id: pid }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '操作失败'); return; }
      toast(res.msg || '已处理');
      if (pickMode) {
        setTimeout(goBackToMembers, 500);
      } else {
        load();
      }
    });
  }

  $('arcSearch').addEventListener('input', function () {
    keyword = this.value.trim();
    render();
  });

  $('arcList').addEventListener('click', function (e) {
    var joinBtn = e.target.closest('[data-i]');
    if (joinBtn && pickMode && !selectMode) {
      var m = people[Number(joinBtn.getAttribute('data-i'))];
      if (!m) { return; }
      confirmDialog('把「' + m.name + '」加入本项目？加入后会从归档里移出。', { okText: '加入' }).then(function (ok) {
        if (ok) { restore(m.key, pickProject); }
      });
      return;
    }
    var card = e.target.closest('[data-card]');
    if (!card) { return; }
    var idx = Number(card.getAttribute('data-card'));
    var p = people[idx];
    if (!p) { return; }
    if (selectMode) {
      picked[p.key] = !picked[p.key];
      render();
      return;
    }
    if (pickMode) { return; }
    location.href = 'member_edit.php?id=' + p.id;
  });

  $('btnBatch').addEventListener('click', function () {
    selectMode = !selectMode;
    if (!selectMode) { picked = {}; }
    render();
  });

  $('btnBatchAll').addEventListener('click', function () {
    var list = visiblePeople();
    var all = list.length > 0 && list.every(function (m) { return !!picked[m.key]; });
    list.forEach(function (m) { picked[m.key] = !all; });
    render();
  });

  $('btnBatchCancel').addEventListener('click', function () {
    selectMode = false;
    picked = {};
    render();
  });

  $('btnBatchDelete').addEventListener('click', function () {
    var keys = [];
    for (var k in picked) {
      if (picked[k]) { keys.push(k); }
    }
    if (!keys.length) { toast('请先选择要删除的人员'); return; }
    confirmDialog('彻底删除所选 ' + keys.length + ' 位归档人员？此操作不可恢复，删除后这些人历史记工与付款里的姓名将无法显示。', { danger: true, okText: '彻底删除' }).then(function (ok) {
      if (!ok) { return; }
      apiPost('admin/member_api.php?action=purge', { keys: keys }).then(function (res) {
        if (res.code !== 0) { toast(res.msg || '删除失败'); return; }
        toast(res.msg || '已删除');
        selectMode = false;
        picked = {};
        load();
      });
    });
  });

  load();
})();
