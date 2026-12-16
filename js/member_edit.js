/* 添加 / 修改成员 */
(function () {
  'use strict';

  var ID = window.MEMBER_ID || 0;
  var current = null;
  var photos = { bank_card_photo: '', id_card_front: '', id_card_back: '' };
  var ratings = { finance: 0, skill: 0, reliable: 0 };
  var docKey = '';
  var previewTarget = null;
  var hasAvatar = false;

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
      ratings.finance = Number(current.starFinance) || 0;
      ratings.skill = Number(current.starSkill) || 0;
      ratings.reliable = Number(current.starReliable) || 0;
      renderRatings();
      if (current.avatar) {
        $('avatarImg').src = current.avatar;
        $('avatarImg').style.display = '';
        $('avatarBox').classList.add('has-photo');
        $('avatarChar').style.display = 'none';
        hasAvatar = true;
      } else {
        // 没头像：展示默认 emoji 头像，点击仍可直接上传替换
        hasAvatar = false;
      }
      if (current.archived) {
        $('btnArchive').style.display = 'none';
        $('btnJoin').style.display = '';
      } else if (!current.isDefault) {
        $('btnArchive').style.display = '';
      }
    });
  }

  /* 综合评分：金融 / 技术 / 可靠，各 5 星；再点当前星数清零 */
  function renderRatings() {
    ['finance', 'skill', 'reliable'].forEach(function (key) {
      var row = document.querySelector('.rate-row[data-rate="' + key + '"]');
      if (!row) { return; }
      var value = Number(ratings[key]) || 0;
      row.querySelectorAll('.rate-star').forEach(function (btn) {
        btn.classList.toggle('on', Number(btn.getAttribute('data-star')) <= value);
      });
      var out = row.querySelector('.rate-val');
      if (out) { out.textContent = value ? value + ' 星' : '未评分'; }
    });
  }

  document.querySelectorAll('.rate-row').forEach(function (row) {
    var key = row.getAttribute('data-rate');
    row.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('.rate-star') : null;
      if (!btn) { return; }
      var n = Number(btn.getAttribute('data-star')) || 0;
      ratings[key] = ratings[key] === n ? 0 : n;
      renderRatings();
    });
  });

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
      // 头像还是默认图：直接选图上传，避免先放大默认头像
      if (target && target.type === 'avatar' && !hasAvatar) {
        startChange(target);
        return;
      }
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
      hasAvatar = true;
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
      id_card_back: photos.id_card_back,
      star_finance: ratings.finance,
      star_skill: ratings.skill,
      star_reliable: ratings.reliable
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

  /* 归档：不再属于本项目，但历史记工与付款全部保留，可在「基础管理 → 归档人员」找回 */
  $('btnArchive').addEventListener('click', function () {
    var unpaid = current && typeof current.unpaid === 'number' ? current.unpaid : 0;
    var msg = '归档后该成员不再出现在本项目的名单与记工中，历史记工和付款都会保留，可在「基础管理 → 归档人员」里找回或加入其他项目。';
    if (unpaid > 0.005) {
      msg += ' 该成员目前还有未付工资 ' + unpaid.toFixed(2) + ' 元，归档后仍需付款。';
    }
    confirmDialog(msg, { danger: true, okText: '归档' }).then(function (ok) {
      if (!ok) { return; }
      apiPost('admin/member_api.php?action=archive', { id: ID }).then(function (res) {
        if (res.code === 0) {
          toast('已归档');
          setTimeout(backToMembers, 400);
        } else {
          toast(res.msg || '归档失败');
        }
      });
    });
  });
  /* 归档成员：在详细页里选择要加入的项目，加入后回到该项目成员列表 */
  $('btnJoin').addEventListener('click', function () {
    apiGet('admin/project_api.php?action=list').then(function (res) {
      var list = (res.code === 0 && res.data) ? res.data : [];
      $('joinProject').innerHTML = list.filter(function (p) {
        return Number(p.status) !== 0;
      }).map(function (p) {
        return '<option value="' + p.id + '">' + escapeHtml(p.name) + '</option>';
      }).join('') || '<option value="">暂无项目</option>';
      openSheet('sheetJoin');
    });
  });

  $('btnJoinOk').addEventListener('click', function () {
    var raw = $('joinProject').value;
    if (raw === '' || raw === null || typeof raw === 'undefined') {
      toast('请先到项目管理创建项目');
      return;
    }
    var pid = Number(raw);
    closeSheet('sheetJoin');
    apiPost('admin/member_api.php?action=restore', { key: 'm:' + ID, project_id: pid }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '操作失败'); return; }
      toast('已加入该项目');
      setTimeout(function () { location.href = 'members.php?project_id=' + pid; }, 500);
    });
  });
})();
