/* 添加 / 修改成员 */
(function () {
  'use strict';

  var ID = window.MEMBER_ID || 0;
  var current = null;
  var photos = { bank_card_photo: '', id_card_front: '', id_card_back: '' };
  var docKey = '';
  var previewTarget = null;

  /* 由身份证号实时推算年龄：不入库，仅用于表单提示 */
  function ageFromIdCard(value) {
    var id = String(value || '').replace(/\s+/g, '');
    var y = 0, m = 0, d = 0;
    if (/^\d{17}[\dXx]$/.test(id)) {
      y = parseInt(id.substr(6, 4), 10); m = parseInt(id.substr(10, 2), 10); d = parseInt(id.substr(12, 2), 10);
    } else if (/^\d{15}$/.test(id)) {
      y = 1900 + parseInt(id.substr(6, 2), 10); m = parseInt(id.substr(8, 2), 10); d = parseInt(id.substr(10, 2), 10);
    } else {
      return 0;
    }
    var now = new Date();
    if (y < 1900 || y > now.getFullYear() || m < 1 || m > 12 || d < 1 || d > 31) { return 0; }
    var birth = new Date(y, m - 1, d);
    if (birth.getFullYear() !== y || birth.getMonth() !== m - 1 || birth.getDate() !== d) { return 0; }
    if (birth > now) { return 0; }
    var age = now.getFullYear() - y;
    if (now.getMonth() + 1 < m || (now.getMonth() + 1 === m && now.getDate() < d)) { age--; }
    return age > 0 ? age : 0;
  }

  function updateAge() {
    var field = $('ageField');
    var out = $('memberAge');
    if (!field || !out) { return; }
    var age = ageFromIdCard($('idCard').value);
    out.textContent = age ? age + ' 岁' : '未填写';
    field.classList.remove('age-warn', 'age-danger');
    if (age >= 54 && age <= 56) {
      field.classList.add('age-warn');
    } else if (age > 56) {
      field.classList.add('age-danger');
    }
  }

  apiGet('admin/job_api.php?action=list').then(function (res) {
    var jobs = (res.code === 0 && res.data) || [];
    var sel = $('memberJob');
    jobs.forEach(function (j) {
      var opt = document.createElement('option');
      opt.value = j.name;
      opt.textContent = j.name + '（' + numText(j.wage) + '元/天）';
      sel.appendChild(opt);
    });
    if (ID) { loadMember(); }
  });

  function fillJob(jobType) {
    var sel = $('memberJob');
    var found = false;
    Array.prototype.forEach.call(sel.options, function (o) {
      if (o.value === jobType) { found = true; }
    });
    if (jobType && !found) {
      var opt = document.createElement('option');
      opt.value = jobType;
      opt.textContent = jobType;
      sel.appendChild(opt);
    }
    sel.value = jobType || '';
  }

  function loadMember() {
    apiGet('admin/member_api.php?action=get&id=' + ID).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '成员不存在'); return; }
      current = res.data;
      $('memberName').value = current.name || '';
      $('memberPhone').value = current.phone || '';
      fillJob(current.jobType || '');
      $('idCard').value = current.idCard || '';
      updateAge();
      $('bankCard').value = current.bankCard || '';
      $('bankName').value = current.bankName || '';
      $('bankCode').value = current.bankCode || '';
      photos.bank_card_photo = current.bankCardPhoto || '';
      photos.id_card_front = current.idCardFront || '';
      photos.id_card_back = current.idCardBack || '';
      renderPhoto('bank_card_photo');
      renderPhoto('id_card_front');
      renderPhoto('id_card_back');
      if (current.avatar) {
        $('avatarImg').src = current.avatar;
        $('avatarImg').style.display = '';
        $('avatarBox').classList.add('has-photo');
        $('avatarChar').style.display = 'none';
      }
      if (!current.isDefault) {
        $('deleteWrap').style.display = '';
      }
    });
  }

  /* 银行卡 / 身份证照片 */
  function renderPhoto(key) {
    var img = $('img_' + key);
    var box = document.querySelector('.doc-box[data-key="' + key + '"]');
    if (!img || !box) { return; }
    var add = box.querySelector('.doc-add');
    var del = document.querySelector('.doc-del[data-clear="' + key + '"]');
    if (photos[key]) {
      img.src = photos[key];
      img.style.display = '';
      box.classList.add('has-photo');
      if (add) { add.style.display = 'none'; }
      if (del) { del.style.display = ''; }
    } else {
      img.removeAttribute('src');
      img.style.display = 'none';
      box.classList.remove('has-photo');
      if (add) { add.style.display = ''; }
      if (del) { del.style.display = 'none'; }
    }
  }

  /* ---------- 点击照片：居中放大预览；更换照片在弹窗内操作 ---------- */
  function showPreview(src, title, target) {
    if (!src) { return; }
    var box = $('photoLightbox');
    $('plImg').src = src;
    $('plImg').alt = title || '照片预览';
    $('plTitle').textContent = title || '照片预览';
    box.classList.add('show');
    box.setAttribute('aria-hidden', 'false');
    previewTarget = target || null;
  }

  function hidePreview() {
    var box = $('photoLightbox');
    if (!box) { return; }
    box.classList.remove('show');
    box.setAttribute('aria-hidden', 'true');
    $('plImg').removeAttribute('src');
    previewTarget = null;
  }

  /* 更换照片：证件照走 docFile，头像走 avatarFile */
  function startChange(target) {
    hidePreview();
    if (!target) { return; }
    if (target.type === 'avatar') {
      if (!ID) { toast('请先保存成员，再设置头像'); return; }
      $('avatarFile').value = '';
      $('avatarFile').click();
    } else {
      docKey = target.key;
      $('docFile').value = '';
      $('docFile').click();
    }
  }

  function bindPreview(host, img, title, target) {
    if (!host || !img) { return; }
    host.addEventListener('click', function () {
      var src = img.getAttribute('src');
      if (!src || img.style.display === 'none') {
        // 空照片框没有大图可看，直接选择图片上传
        startChange(target);
        return;
      }
      showPreview(src, title, target);
    });
  }

  bindPreview($('avatarBox'), $('avatarImg'), '头像', { type: 'avatar' });
  document.querySelectorAll('.doc-box').forEach(function (box) {
    var photo = box.closest('.doc-photo');
    var nameEl = photo ? photo.querySelector('.doc-name') : null;
    bindPreview(box, box.querySelector('img'), nameEl ? nameEl.textContent.trim() : '证件照片',
      { type: 'doc', key: box.getAttribute('data-key') });
  });

  $('plClose').addEventListener('click', function () { hidePreview(); });
  $('plChange').addEventListener('click', function () { startChange(previewTarget); });
  $('photoLightbox').addEventListener('click', function (e) {
    if (e.target === this) { hidePreview(); }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { hidePreview(); }
  });

  $('docFile').addEventListener('change', function () {
    var file = this.files && this.files[0];
    this.value = '';
    if (!file || !docKey) { return; }
    var fd = new FormData();
    fd.append('photo', file);
    fd.append('key', docKey);
    fd.append('prev', photos[docKey] || '');
    if (ID) { fd.append('id', ID); }
    fetch('admin/member_api.php?action=upload_photo', {
      method: 'POST', credentials: 'same-origin', body: fd
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '上传失败'); return; }
      photos[docKey] = res.data.path;
      renderPhoto(docKey);
      toast('照片已上传，记得点保存');
    }).catch(function () { toast('网络异常'); });
  });

  document.querySelectorAll('.doc-del').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var key = btn.getAttribute('data-clear');
      photos[key] = '';
      renderPhoto(key);
    });
  });

  /* 头像上传 */
  $('avatarFile').addEventListener('change', function () {
    var file = this.files && this.files[0];
    this.value = '';
    if (!file) { return; }
    var fd = new FormData();
    fd.append('avatar', file);
    fetch('admin/member_api.php?action=upload_avatar&id=' + ID, {
      method: 'POST', credentials: 'same-origin', body: fd
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '上传失败'); return; }
      $('avatarImg').src = res.data.avatar;
      $('avatarImg').style.display = '';
      $('avatarBox').classList.add('has-photo');
      $('avatarChar').style.display = 'none';
      toast('头像已更新');
    }).catch(function () { toast('网络异常'); });
  });

  /* 保存 */
  function save() {
    var name = $('memberName').value.trim();
    var phone = $('memberPhone').value.trim();
    var job = $('memberJob').value;
    if (!name) { toast('请输入姓名'); $('memberName').focus(); return; }
    if (phone && !/^\d{11}$/.test(phone)) { toast('手机号需为 11 位'); $('memberPhone').focus(); return; }

    var url = ID ? 'admin/member_api.php?action=update' : 'admin/member_api.php?action=add';
    var data = {
      name: name, phone: phone, job_type: job,
      bank_card: $('bankCard').value.trim(),
      id_card: $('idCard').value.trim(),
      bank_name: $('bankName').value.trim(),
      bank_code: $('bankCode').value.trim(),
      bank_card_photo: photos.bank_card_photo,
      id_card_front: photos.id_card_front,
      id_card_back: photos.id_card_back
    };
    if (ID) { data.id = ID; }
    // 新增成员时带上所属项目；修改成员归属不变，无需提交
    var pid = Number(window.MEMBER_PROJECT) || 0;
    if (!ID && pid > 0) { data.project_id = pid; }
    apiPost(url, data).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '保存失败'); return; }
      toast('已保存');
      setTimeout(backToMembers, 400);
    });
  }

  /* 保存 / 删除后返回成员列表：优先回退，避免重复堆叠「成员管理」历史记录 */
  function backToMembers() {
    var pid = Number(window.MEMBER_PROJECT) || 0;
    var listUrl = 'members.php' + (pid > 0 ? '?project_id=' + pid : '');
    try {
      if (history.length > 1 && document.referrer && document.referrer.indexOf(location.origin) === 0 &&
          document.referrer.indexOf('members.php') !== -1) {
        history.back();
        return;
      }
    } catch (e) {}
    location.replace(listUrl);
  }

  $('idCard').addEventListener('input', updateAge);
  updateAge();

  $('btnSave').addEventListener('click', save);
  window.onFieldEnterLast = save;

  $('btnDelete').addEventListener('click', function () {
    confirmDialog('删除后该成员不再出现在记工列表，确定删除吗？', { danger: true, okText: '删除' }).then(function (ok) {
      if (!ok) { return; }
      apiPost('admin/member_api.php?action=delete', { id: ID }).then(function (res) {
        if (res.code === 0) {
          toast('已删除');
          setTimeout(backToMembers, 400);
        } else {
          toast(res.msg || '删除失败');
        }
      });
    });
  });
})();
