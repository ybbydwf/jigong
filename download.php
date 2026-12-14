<?php
/**
 * App 下载页
 * 三个下载入口的链接由站点管理员在下面填写，留空则显示为「待填写」。
 * 填写后即在本页生效，访客点击对应按钮会打开填写的地址。
 */
$DOWNLOAD_LINKS = array(
    'android' => '',   // 安卓 APK 下载地址，例如 https://example.com/jigong.apk
    'ios'     => '',   // 苹果 App Store / 企业签名安装地址
    'harmony' => '',   // 鸿蒙应用市场 / 安装包下载地址
);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#ffffff">
<title>下载 App · 记工</title>
<style>
:root{
  --brand:#2f6be6; --brand-deep:#1f4fbc; --brand-soft:#eaf1ff; --brand-line:#cddcff;
  --accent:#e8902c; --accent-soft:#fff4e4;
  --green:#16a34a; --green-soft:#eaf8f0;
  --ink:#1d2433; --ink-2:#566074; --ink-3:#98a2b3;
  --line:#e7eaf0; --line-strong:#d9dfe8; --canvas:#f4f6fa; --surface:#fff; --surface-2:#f8fafc;
  --side:#111827;
  --r:16px; --r-lg:24px;
  --sh:0 12px 32px rgba(16,24,40,.09); --sh-lg:0 28px 70px rgba(16,24,40,.16);
  --max:1180px;
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Hiragino Sans GB","Microsoft YaHei",sans-serif;color:var(--ink);background:var(--surface);line-height:1.6;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}
button{font-family:inherit;border:0;background:none;cursor:pointer;color:inherit}
img{display:block;max-width:100%}
.wrap{max-width:var(--max);margin:0 auto;padding:0 32px}

/* 导航 */
.nav{position:sticky;top:0;z-index:50;background:rgba(255,255,255,.88);backdrop-filter:saturate(160%) blur(14px);border-bottom:1px solid var(--line)}
.nav-in{max-width:var(--max);margin:0 auto;padding:0 32px;height:72px;display:flex;align-items:center;justify-content:space-between}
.brand{display:flex;align-items:center;gap:11px}
.brand img{width:38px;height:38px;border-radius:10px}
.brand-txt{display:flex;flex-direction:column;line-height:1.15}
.brand-txt b{font-size:19px;letter-spacing:.14em;font-weight:800}
.brand-txt small{font-size:11px;color:var(--ink-3);letter-spacing:.06em;margin-top:3px}
.nav-back{display:inline-flex;align-items:center;gap:7px;font-size:14px;color:var(--ink-2);margin-left:auto;transition:color .2s}
.nav-back:hover{color:var(--brand)}
.btn-login{font-size:14px;font-weight:600;color:var(--brand);border:1.5px solid var(--brand-line);background:var(--brand-soft);padding:9px 22px;border-radius:999px;transition:all .2s;margin-left:24px}
.btn-login:hover{background:var(--brand);color:#fff;border-color:var(--brand);transform:translateY(-1px)}

/* Hero */
.hero{position:relative;overflow:hidden;text-align:center;background:
  radial-gradient(760px 420px at 50% -6%,#e7efff 0%,rgba(231,239,255,0) 62%),
  radial-gradient(520px 360px at 100% 90%,#fff6e9 0%,rgba(255,246,233,0) 60%),#fff}
.hero-in{padding-top:88px;padding-bottom:76px}
.eyebrow{display:inline-flex;align-items:center;gap:9px;font-size:13px;font-weight:600;color:var(--brand);background:var(--brand-soft);border:1px solid var(--brand-line);padding:6px 14px;border-radius:999px}
.eyebrow .dot{width:6px;height:6px;border-radius:50%;background:var(--brand)}
.hero h1{font-size:clamp(38px,4.2vw,56px);line-height:1.16;letter-spacing:-.02em;font-weight:800;margin:22px 0 16px}
.hero h1 .hl{color:var(--brand-deep)}
.hero-lead{font-size:17px;color:var(--ink-2);max-width:580px;margin:0 auto;line-height:1.85}
.hero-tips{display:flex;justify-content:center;flex-wrap:wrap;gap:12px;margin-top:30px}
.hero-tips span{display:inline-flex;align-items:center;gap:7px;font-size:13px;color:var(--ink-2);background:#fff;border:1px solid var(--line);border-radius:999px;padding:8px 15px;box-shadow:var(--sh)}
.hero-tips svg{color:var(--brand)}

/* 三平台卡片 */
.sec{padding:84px 0}
.plat-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:22px;margin-top:8px}
.plat{position:relative;background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:34px 30px 30px;text-align:center;box-shadow:var(--sh);transition:transform .3s,box-shadow .3s,border-color .3s;overflow:hidden}
.plat:hover{transform:translateY(-6px);box-shadow:var(--sh-lg)}
.plat::before{content:"";position:absolute;left:0;top:0;right:0;height:4px}
.plat.android::before{background:var(--green)}
.plat.ios::before{background:var(--ink)}
.plat.harmony::before{background:var(--brand)}
.plat-icon{width:72px;height:72px;border-radius:20px;margin:0 auto 20px;display:flex;align-items:center;justify-content:center}
.plat.android .plat-icon{background:var(--green-soft);color:var(--green)}
.plat.ios .plat-icon{background:#eef0f4;color:var(--ink)}
.plat.harmony .plat-icon{background:var(--brand-soft);color:var(--brand)}
.plat h2{font-size:22px;font-weight:800;margin-bottom:6px}
.plat .os{font-size:12px;color:var(--ink-3);font-weight:600;letter-spacing:.08em;text-transform:uppercase;margin-bottom:16px}
.plat .desc{font-size:14px;color:var(--ink-2);line-height:1.75;min-height:50px}
.plat .ver{display:inline-block;font-size:12px;color:var(--ink-2);background:var(--surface-2);border:1px solid var(--line);padding:5px 12px;border-radius:999px;margin:16px 0 22px}
.btn-dl{display:flex;align-items:center;justify-content:center;gap:9px;width:100%;height:52px;border-radius:13px;font-size:15px;font-weight:700;color:#fff;transition:all .2s}
.btn-dl:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgba(16,24,40,.18)}
.btn-dl.empty{opacity:.62}
.android .btn-dl{background:var(--green)}
.ios .btn-dl{background:var(--ink)}
.harmony .btn-dl{background:var(--brand)}
.link-state{display:flex;align-items:center;justify-content:center;gap:6px;margin-top:14px;font-size:12px;min-height:20px}
.link-state.ok{color:var(--green)}
.link-state.none{color:var(--ink-3)}
.link-state a{max-width:230px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--brand)}
.link-edit{margin-top:12px;font-size:12px;color:var(--ink-3);border-bottom:1px dashed var(--ink-3);padding-bottom:1px;transition:color .2s,border-color .2s}
.link-edit:hover{color:var(--brand);border-color:var(--brand)}
.badge-soon{position:absolute;top:20px;right:20px;font-size:10px;font-weight:700;color:var(--accent);background:var(--accent-soft);padding:4px 9px;border-radius:6px}

/* 说明区 */
.note{background:var(--canvas);border-top:1px solid var(--line);padding:72px 0}
.note-grid{display:grid;grid-template-columns:1fr 1fr;gap:54px;align-items:start}
.note h2{font-size:30px;font-weight:800;letter-spacing:-.02em;margin-bottom:14px}
.note p{color:var(--ink-2);font-size:15px;line-height:1.85}
.note-list{margin-top:22px;display:flex;flex-direction:column;gap:16px}
.note-item{display:flex;gap:14px;align-items:flex-start}
.note-item i{flex:none;width:30px;height:30px;border-radius:9px;background:var(--brand-soft);color:var(--brand);font-style:normal;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center}
.note-item b{font-size:14px;display:block;margin-bottom:3px}
.note-item span{font-size:13px;color:var(--ink-2);line-height:1.65}

/* 页脚 */
.footer{background:var(--side);color:#94a0b4;padding:34px 0 28px}
.footer-in{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:18px}
.footer .brand img{width:32px;height:32px}
.footer .brand-txt b{color:#fff;font-size:16px}
.footer .brand-txt small{color:#758199}
.footer p{font-size:12px;color:#758199}
.footer a{font-size:12px}
.footer a:hover{color:#fff}

/* 填写链接弹窗 */
.mask{position:fixed;inset:0;background:rgba(13,21,36,.55);backdrop-filter:blur(4px);z-index:100;display:none;align-items:center;justify-content:center;padding:20px}
.mask.show{display:flex}
.modal{background:#fff;width:100%;max-width:440px;border-radius:22px;box-shadow:var(--sh-lg);padding:30px;position:relative}
.modal h3{font-size:20px;margin-bottom:6px}
.modal .sub{font-size:13px;color:var(--ink-3);margin-bottom:22px}
.modal-close{position:absolute;right:16px;top:14px;width:32px;height:32px;border-radius:9px;color:var(--ink-3);display:flex;align-items:center;justify-content:center}
.modal-close:hover{background:var(--canvas);color:var(--ink)}
.modal label{display:block;font-size:12px;color:var(--ink-2);margin:14px 0 6px;font-weight:600}
.modal input{width:100%;height:44px;border:1.5px solid var(--line);border-radius:11px;padding:0 13px;font-size:13px;outline:none;transition:border-color .2s,box-shadow .2s}
.modal input:focus{border-color:var(--brand);box-shadow:0 0 0 3px var(--brand-soft)}
.modal-actions{display:flex;gap:10px;margin-top:24px}
.modal-actions button{flex:1;height:44px;border-radius:11px;font-size:14px;font-weight:600}
.mbtn-ghost{background:var(--canvas);color:var(--ink-2)}
.mbtn-primary{background:var(--brand);color:#fff}
.toast{position:fixed;left:50%;bottom:34px;transform:translate(-50%,20px);background:rgba(29,36,51,.94);color:#fff;font-size:13px;padding:11px 20px;border-radius:10px;opacity:0;pointer-events:none;transition:all .25s;z-index:200}
.toast.show{opacity:1;transform:translate(-50%,0)}
@media(max-width:900px){.plat-grid{grid-template-columns:1fr;max-width:460px;margin:0 auto}.note-grid{grid-template-columns:1fr;gap:36px}.nav-back{font-size:0}.nav-back svg{width:20px;height:20px}}
@media(max-width:560px){.wrap,.nav-in{padding:0 18px}.hero-in{padding-top:64px}.hero h1{font-size:36px}.plat{padding:30px 22px 26px}}
</style>
</head>
<body>

<!-- ============ 导航 ============ -->
<header class="nav">
  <div class="nav-in">
    <a class="brand" href="login.php">
      <img src="images/logo.png" alt="记工">
      <span class="brand-txt"><b>记工</b><small>工地记工 · 考勤 · 结算</small></span>
    </a>
    <a class="nav-back" href="login.php">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>返回介绍页
    </a>
    <a class="btn-login" href="login.php">登录</a>
  </div>
</header>

<!-- ============ Hero ============ -->
<section class="hero">
  <div class="wrap hero-in">
    <span class="eyebrow"><span class="dot"></span>记工 Android / iOS / HarmonyOS 客户端</span>
    <h1>把工地装进口袋，<span class="hl">随时记一笔</span></h1>
    <p class="hero-lead">在工地用手机记工、拍照、查账，回到办公室在电脑上对账结算。选择你的设备，下载「记工」App。</p>
    <div class="hero-tips">
      <span><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>与网页端数据实时同步</span>
      <span><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>同一账号通用</span>
      <span><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>支持设备指纹解锁</span>
    </div>
  </div>
</section>

<!-- ============ 三平台下载 ============ -->
<section class="sec">
  <div class="wrap">
    <div class="plat-grid">

      <!-- 安卓 -->
      <div class="plat android" data-key="android">
        <div class="plat-icon"><svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M6 9h12v8a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V9z"/><path d="M3 10v6a1.5 1.5 0 0 0 3 0v-6a1.5 1.5 0 0 0-3 0zM18 10v6a1.5 1.5 0 0 0 3 0v-6a1.5 1.5 0 0 0-3 0z"/><path d="M7 9a5 5 0 0 1 10 0M8.5 5.5 7 3.6M15.5 5.5 17 3.6"/><circle cx="9.5" cy="13" r=".7" fill="currentColor" stroke="none"/><circle cx="14.5" cy="13" r=".7" fill="currentColor" stroke="none"/></svg></div>
        <h2>安卓下载</h2>
        <div class="os">Android</div>
        <p class="desc">适用于安卓手机与平板，可直接安装 APK 安装包。</p>
        <span class="ver">Android 6.0 及以上</span>
        <button class="btn-dl empty" data-download="android">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>下载 APK
        </button>
        <div class="link-state none" data-state="android">下载链接待填写</div>
        <button class="link-edit" data-edit="android">填写下载链接</button>
      </div>

      <!-- 苹果 -->
      <div class="plat ios" data-key="ios">
        <span class="badge-soon">链接待填</span>
        <div class="plat-icon"><svg width="38" height="38" viewBox="0 0 24 24" fill="currentColor"><path d="M16.4 12.9c0-2.3 1.9-3.4 2-3.5-1.1-1.6-2.8-1.8-3.4-1.8-1.4-.1-2.8.9-3.5.9-.7 0-1.8-.8-3-.8-1.5 0-2.9.9-3.7 2.2-1.6 2.7-.4 6.8 1.1 9 .8 1.1 1.6 2.3 2.8 2.2 1.1 0 1.6-.7 2.9-.7s1.7.7 2.9.7c1.2 0 2-1.1 2.7-2.2.9-1.2 1.2-2.4 1.2-2.5-.1 0-2.1-.8-2.1-3.3zM14.2 6.3c.6-.8 1-1.8.9-2.9-.9 0-2 .6-2.7 1.4-.6.7-1.1 1.8-1 2.8 1 .1 2.1-.5 2.8-1.3z"/></svg></div>
        <h2>苹果下载</h2>
        <div class="os">iOS</div>
        <p class="desc">支持 iPhone 与 iPad，可通过 App Store 或企业签名安装。</p>
        <span class="ver">iOS 13.0 及以上</span>
        <button class="btn-dl empty" data-download="ios">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>前往下载
        </button>
        <div class="link-state none" data-state="ios">下载链接待填写</div>
        <button class="link-edit" data-edit="ios">填写下载链接</button>
      </div>

      <!-- 鸿蒙 -->
      <div class="plat harmony" data-key="harmony">
        <span class="badge-soon">链接待填</span>
        <div class="plat-icon"><svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M12 3.2c1 2.4 1 4.6 0 6.5-1-1.9-1-4.1 0-6.5zM12 3.2c-2.4 1-4.6 1-6.5 0 1.9-1 4.1-1 6.5 0zM12 3.2c2.4 1 4.6 1 6.5 0-1.9-1-4.1-1-6.5 0z"/><path d="M12 21c-1-2.4-1-4.6 0-6.5 1 1.9 1 4.1 0 6.5zM12 21c-2.4-1-4.6-1-6.5 0 1.9 1 4.1 1 6.5 0zM12 21c2.4-1 4.6-1 6.5 0-1.9 1-4.1 1-6.5 0z"/><path d="M3.2 12c2.4-1 4.6-1 6.5 0-1.9 1-4.1 1-6.5 0zM20.8 12c-2.4 1-4.6 1-6.5 0 1.9-1 4.1-1 6.5 0z"/><circle cx="12" cy="12" r="2.4"/></svg></div>
        <h2>鸿蒙下载</h2>
        <div class="os">HarmonyOS</div>
        <p class="desc">适用于 HarmonyOS 设备，可通过应用市场或安装包下载。</p>
        <span class="ver">HarmonyOS 3.0 及以上</span>
        <button class="btn-dl empty" data-download="harmony">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>前往下载
        </button>
        <div class="link-state none" data-state="harmony">下载链接待填写</div>
        <button class="link-edit" data-edit="harmony">填写下载链接</button>
      </div>

    </div>
  </div>
</section>

<!-- ============ 说明 ============ -->
<section class="note">
  <div class="wrap note-grid">
    <div>
      <h2>安装后怎么用？</h2>
      <p>App 与网页端使用同一套账号和数据库。安装完成后登录，你创建的项目、成员和记工记录都会自动同步过来。</p>
    </div>
    <div class="note-list">
      <div class="note-item"><i>1</i><div><b>设置服务器地址</b><span>首次打开 App，在登录页点服务器地址旁的「修改」，填入后端地址（以 http:// 或 https:// 开头），也可在「我的 → 设置」里改。</span></div></div>
      <div class="note-item"><i>2</i><div><b>用同一账号登录</b><span>输入网页端注册的手机号或用户名，项目、成员、记工数据全部共用。</span></div></div>
      <div class="note-item"><i>3</i><div><b>开始记工</b><span>在「记一笔」里录入点工、计件、加班和现场照片；共享代班的记录会先进入「待确认」。</span></div></div>
    </div>
  </div>
</section>

<footer class="footer">
  <div class="wrap footer-in">
    <a class="brand" href="login.php"><img src="images/logo.png" alt="记工"><span class="brand-txt"><b>记工</b><small>每天记一笔，工钱不再糊涂</small></span></a>
    <p>工地记工 · 考勤 · 付款 · 对账 一体化工作台</p>
    <a href="login.php">返回介绍页 →</a>
  </div>
</footer>

<!-- 填写链接弹窗 -->
<div class="mask" id="mask">
  <div class="modal" role="dialog" aria-modal="true">
    <button class="modal-close" id="closeModal" aria-label="关闭"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
    <h3 id="modalTitle">填写下载链接</h3>
    <p class="sub">填入后点击「下载」即可打开对应地址，链接保存在当前浏览器中。</p>
    <label for="linkInput">下载链接地址</label>
    <input id="linkInput" type="text" placeholder="https:// 或 http:// 开头的完整地址">
    <div class="modal-actions">
      <button class="mbtn-ghost" id="clearLink">清空</button>
      <button class="mbtn-primary" id="saveLink">保存链接</button>
    </div>
  </div>
</div>
<div class="toast" id="toast"></div>

<script>
/* =========================================================
   下载链接：优先取页面填写（本地保存），否则用管理员在 PHP 顶部配置的值
   ========================================================= */
const DOWNLOAD_LINKS = <?php echo json_encode($DOWNLOAD_LINKS, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

(function(){
  const KEY='jigong_download_links_v1';
  const NAMES={android:'安卓',ios:'苹果',harmony:'鸿蒙'};
  let links={};
  try{ links=Object.assign({},DOWNLOAD_LINKS,JSON.parse(localStorage.getItem(KEY)||'{}')); }
  catch(e){ links=Object.assign({},DOWNLOAD_LINKS); }
  const mask=document.getElementById('mask');
  const input=document.getElementById('linkInput');
  const toastEl=document.getElementById('toast');
  let curKey='', timer;
  function toast(msg){toastEl.textContent=msg;toastEl.classList.add('show');clearTimeout(timer);timer=setTimeout(()=>toastEl.classList.remove('show'),2200)}
  function persist(){try{localStorage.setItem(KEY,JSON.stringify(links))}catch(e){}}
  function render(){
    document.querySelectorAll('[data-key]').forEach(card=>{
      const key=card.dataset.key;
      const url=(Object.prototype.hasOwnProperty.call(links,key)?links[key]:'').trim();
      const btn=card.querySelector('[data-download]');
      const st=card.querySelector('[data-state]');
      const edit=card.querySelector('[data-edit]');
      const fixed=!!((DOWNLOAD_LINKS[key]||'').trim()); // 管理员已在 PHP 顶部配置
      btn.classList.toggle('empty',!url);
      const badge=card.querySelector('.badge-soon');
      if(badge) badge.style.display=url?'none':'';
      if(edit) edit.style.display=fixed?'none':''; // 已配置则隐藏“填写链接”入口
      if(url){
        st.className='link-state ok';
        st.innerHTML='<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg><a href="'+url+'" target="_blank" rel="noopener">'+url.replace(/^https?:\/\//,'')+'</a>';
      }else{
        st.className='link-state none';
        st.textContent='下载链接待填写';
      }
    });
  }
  document.querySelectorAll('[data-edit]').forEach(btn=>{
    btn.addEventListener('click',()=>{
      curKey=btn.dataset.edit;
      document.getElementById('modalTitle').textContent='填写'+NAMES[curKey]+'下载链接';
      input.value=links[curKey]||'';
      mask.classList.add('show');
      setTimeout(()=>input.focus(),100);
    });
  });
  document.getElementById('closeModal').addEventListener('click',()=>mask.classList.remove('show'));
  mask.addEventListener('click',e=>{if(e.target===mask)mask.classList.remove('show')});
  document.addEventListener('keydown',e=>{if(e.key==='Escape')mask.classList.remove('show')});
  document.getElementById('saveLink').addEventListener('click',()=>{
    const v=input.value.trim();
    if(v && !/^https?:\/\//i.test(v)){toast('请以 http:// 或 https:// 开头');return}
    links[curKey]=v; persist(); render(); mask.classList.remove('show');
    toast(v?NAMES[curKey]+'下载链接已保存':'已清空');
  });
  document.getElementById('clearLink').addEventListener('click',()=>{input.value=''});
  document.querySelectorAll('[data-download]').forEach(btn=>{
    btn.addEventListener('click',()=>{
      const key=btn.dataset.download, url=(links[key]||'').trim();
      if(url){window.open(url,'_blank','noopener')}
      else{toast('尚未填写'+NAMES[key]+'下载链接，点下方「填写下载链接」添加')}
    });
  });
  render();
})();
</script>
</body>
</html>
