/* 工资管理列表 + 工种编辑弹窗 */
(function () {
  'use strict';

  var jobs = [];
  var editId = 0;

  function load() {
    apiGet('admin/job_api.php?action=list').then(function (res) {
      jobs = (res.code === 0 && res.data) || [];
      if (!jobs.length) {
        $('jobList').innerHTML = '';
        $('jobEmpty').style.display = '';
        return;
      }
      $('jobEmpty').style.display = 'none';
      $('jobList').innerHTML = jobs.map(function (j) {
        var hours = Number(j.hours) > 0 ? numText(j.hours) + ' 小时/工' : '10 小时/工';
        return '<button class="wage-card" type="button" data-id="' + j.id + '">' +
          '<span class="w-icon">' + escapeHtml((j.name || '工').slice(0, 1)) + '</span>' +
          '<span class="w-info">' +
            '<span class="w-name">' + escapeHtml(j.name) + '</span>' +
            '<span class="w-hours">' + hours + '</span>' +
          '</span>' +
          '<span class="w-money">' + numText(j.wage) + '<em>元/天</em></span>' +
          '<i class="chev"></i>' +
        '</button>';
      }).join('');
    });
  }

  function openForm(id) {
    editId = id || 0;
    $('jobName').value = '';
    $('jobWage').value = '';
    $('jobHours').value = '10';
    $('btnJobDelete').style.display = 'none';
    if (editId) {
      $('jobDialogTitle').textContent = '修改工种';
      apiGet('admin/job_api.php?action=get&id=' + editId).then(function (res) {
        if (res.code !== 0) { toast(res.msg || '工种不存在'); return; }
        $('jobName').value = res.data.name;
        $('jobWage').value = numText(res.data.wage);
        $('jobHours').value = numText(res.data.hours || 10);
        $('btnJobDelete').style.display = '';
      });
    } else {
      $('jobDialogTitle').textContent = '添加工种';
    }
    openSheet('sheetJob');
    setTimeout(function () { $('jobName').focus(); }, 60);
  }

  function save() {
    var name = $('jobName').value.trim();
    var wage = parseFloat($('jobWage').value);
    var hours = parseFloat($('jobHours').value);
    if (!name) { toast('请输入工种名称'); $('jobName').focus(); return; }
    if (isNaN(wage) || wage < 0) { toast('请输入每天工资'); $('jobWage').focus(); return; }
    if (isNaN(hours) || hours <= 0 || hours > 24) { toast('计工时长需在 1~24 小时之间'); $('jobHours').focus(); return; }

    var url = editId ? 'admin/job_api.php?action=update' : 'admin/job_api.php?action=add';
    var data = { name: name, wage: wage, hours: hours };
    if (editId) { data.id = editId; }
    apiPost(url, data).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '保存失败'); return; }
      toast('已保存');
      closeSheet('sheetJob');
      load();
    });
  }

  $('btnAdd').addEventListener('click', function () { openForm(0); });

  $('jobList').addEventListener('click', function (e) {
    var card = e.target.closest('[data-id]');
    if (card) { openForm(Number(card.getAttribute('data-id'))); }
  });

  $('btnJobSave').addEventListener('click', save);
  window.onFieldEnterLast = save;

  $('btnJobDelete').addEventListener('click', function () {
    if (!editId) { return; }
    confirmDialog('删除该工种后，使用该工种的成员将变为未设工种，确定删除吗？', { danger: true, okText: '删除' }).then(function (ok) {
      if (!ok) { return; }
      apiPost('admin/job_api.php?action=delete', { id: editId }).then(function (res) {
        if (res.code === 0) {
          toast('已删除');
          closeSheet('sheetJob');
          load();
        } else {
          toast(res.msg || '删除失败');
        }
      });
    });
  });

  load();
})();
