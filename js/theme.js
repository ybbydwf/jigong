/* 主题设置：应用主题（只提交主题目录名，由后端校验） */
(function () {
  var buttons = document.querySelectorAll('.js-theme-use');
  if (!buttons.length) { return; }

  Array.prototype.forEach.call(buttons, function (btn) {
    btn.addEventListener('click', function () {
      var slug = btn.getAttribute('data-slug') || '';
      var name = btn.getAttribute('data-name') || slug;
      if (!slug) { return; }
      btn.disabled = true;
      btn.textContent = '切换中…';

      fetch('admin/theme_api.php?action=activate', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ slug: slug })
      }).then(function (res) {
        return res.json();
      }).then(function (res) {
        if (res && res.code === 0) {
          toast(res.msg || ('已切换到「' + name + '」'));
          setTimeout(function () { location.reload(); }, 500);
        } else {
          btn.disabled = false;
          btn.textContent = '应用该主题';
          toast((res && res.msg) || '切换失败');
        }
      }).catch(function () {
        btn.disabled = false;
        btn.textContent = '应用该主题';
        toast('网络错误，请重试');
      });
    });
  });
})();
