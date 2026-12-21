<!DOCTYPE html>
<!--
  App 下载页
  安卓 APK 下载地址已直接写死在页面中（下方 .btn-dl 的 href）。
  目前只提供安卓下载，苹果 / 鸿蒙下载项已暂时移除。
  如需更换地址，直接修改 .btn-dl 的 href 即可。
-->
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#ffffff">
<title>下载 App · 记工</title>
<style>
:root{
  --brand:#2f6be6; --brand-deep:#1a4bb5; --brand-soft:#eaf1ff; --brand-line:#cddcff;
  --green:#16a34a; --green-2:#22c55e; --green-soft:#eaf8f0;
  --ink:#141b2d; --ink-2:#5a6478; --ink-3:#9aa4b5;
  --line:#e8ecf3; --canvas:#f6f8fc; --surface:#fff; --surface-2:#f8fafc;
  --side:#111827;
  --sh:0 10px 30px rgba(20,30,60,.08);
  --sh-lg:0 30px 70px rgba(20,40,90,.16);
  --max:1180px;
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Hiragino Sans GB","Microsoft YaHei",sans-serif;color:var(--ink);background:var(--surface);line-height:1.6;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}
img{display:block;max-width:100%}
.wrap{max-width:var(--max);margin:0 auto;padding:0 32px}

/* ===== 导航 ===== */
.nav{position:sticky;top:0;z-index:50;background:rgba(255,255,255,.86);backdrop-filter:saturate(160%) blur(16px);border-bottom:1px solid var(--line)}
.nav-in{max-width:var(--max);margin:0 auto;padding:0 32px;height:72px;display:flex;align-items:center;gap:24px}
.brand{display:flex;align-items:center;gap:11px}
.brand img{width:38px;height:38px;border-radius:10px}
.brand-txt{display:flex;flex-direction:column;line-height:1.15}
.brand-txt b{font-size:19px;letter-spacing:.14em;font-weight:800}
.brand-txt small{font-size:11px;color:var(--ink-3);letter-spacing:.06em;margin-top:3px}
.nav-back{display:inline-flex;align-items:center;gap:7px;font-size:14px;color:var(--ink-2);margin-left:auto;transition:color .2s}
.nav-back:hover{color:var(--brand)}
.btn-login{font-size:14px;font-weight:600;color:var(--brand);border:1.5px solid var(--brand-line);background:var(--brand-soft);padding:9px 22px;border-radius:999px;transition:all .2s}
.btn-login:hover{background:var(--brand);color:#fff;border-color:var(--brand);transform:translateY(-1px)}

/* ===== Hero ===== */
.hero{position:relative;overflow:hidden;background:linear-gradient(180deg,#f7faff 0%,#fff 100%)}
.hero::before{content:"";position:absolute;top:-300px;left:50%;transform:translateX(-50%);width:1200px;height:760px;border-radius:50%;background:radial-gradient(closest-side,rgba(88,140,255,.18),transparent 72%)}
.hero::after{content:"";position:absolute;right:-140px;top:80px;width:460px;height:460px;border-radius:50%;background:radial-gradient(closest-side,rgba(34,197,94,.12),transparent 70%)}
.hero-in{position:relative;z-index:1;display:grid;grid-template-columns:1.05fr .95fr;gap:56px;align-items:center;padding-top:84px;padding-bottom:96px}
.eyebrow{display:inline-flex;align-items:center;gap:9px;font-size:13px;font-weight:600;color:var(--brand);background:var(--brand-soft);border:1px solid var(--brand-line);padding:7px 15px;border-radius:999px}
.eyebrow .dot{width:7px;height:7px;border-radius:50%;background:var(--brand);box-shadow:0 0 0 4px rgba(47,107,230,.14)}
.hero h1{font-size:clamp(40px,4.4vw,58px);line-height:1.15;letter-spacing:-.03em;font-weight:800;margin:24px 0 20px}
.hero h1 .hl{color:var(--brand-deep);position:relative;white-space:nowrap;isolation:isolate}
.hero h1 .hl::after{content:"";position:absolute;left:0;right:0;bottom:2px;height:10px;background:rgba(47,107,230,.14);border-radius:4px;z-index:-1}
.hero-lead{font-size:17px;color:var(--ink-2);max-width:520px;line-height:1.9}
.hero-tips{display:flex;flex-wrap:wrap;gap:12px;margin-top:30px}
.hero-tips span{display:inline-flex;align-items:center;gap:8px;font-size:13px;color:var(--ink-2);background:#fff;border:1px solid var(--line);border-radius:999px;padding:8px 15px;box-shadow:var(--sh)}
.hero-tips svg{color:var(--brand)}
.hero-cta{margin-top:34px;display:flex;align-items:center;gap:18px;flex-wrap:wrap}
.btn-hero{display:inline-flex;align-items:center;gap:10px;height:52px;padding:0 26px;border-radius:14px;background:var(--brand-deep);color:#fff;font-size:15px;font-weight:700;box-shadow:0 12px 26px rgba(26,75,181,.28);transition:all .2s}
.btn-hero:hover{transform:translateY(-2px);box-shadow:0 18px 32px rgba(26,75,181,.36)}
.hero-note{font-size:13px;color:var(--ink-3)}
.hero-note b{color:var(--ink-2);font-weight:600}

/* 手机模型 */
.phone-stage{position:relative;display:flex;align-items:center;justify-content:center;min-height:580px}
.phone-stage::before{content:"";position:absolute;width:380px;height:380px;border-radius:50%;background:linear-gradient(135deg,rgba(47,107,230,.16),rgba(34,197,94,.12));filter:blur(10px)}
.phone{position:relative;width:288px;height:574px;background:linear-gradient(160deg,#1e293b,#0b1220);border-radius:44px;padding:10px;box-shadow:0 40px 80px rgba(15,23,42,.3),0 10px 24px rgba(15,23,42,.18);animation:float 7s ease-in-out infinite}
.phone::before{content:"";position:absolute;top:16px;left:50%;transform:translateX(-50%);width:92px;height:22px;border-radius:14px;background:#0b1220;z-index:3}
@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
.screen{height:100%;border-radius:35px;background:#f6f8fc;overflow:hidden;display:flex;flex-direction:column}
.screen-head{background:linear-gradient(135deg,#3776ea,#1f4fbc);padding:46px 20px 24px;color:#fff}
.screen-head .sh-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:22px}
.screen-head .sh-title{font-size:15px;font-weight:800;letter-spacing:.1em}
.screen-head .sh-avatar{width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.22);border:1px solid rgba(255,255,255,.35)}
.sh-label{font-size:11px;opacity:.78;letter-spacing:.06em}
.sh-num{font-size:38px;font-weight:800;line-height:1.2;margin:4px 0 2px}
.sh-num span{font-size:13px;font-weight:600;opacity:.85;margin-left:4px}
.sh-sub{font-size:11px;opacity:.8}
.screen-stats{display:grid;grid-template-columns:1fr 1fr;gap:10px;padding:16px 16px 8px}
.sstat{background:#fff;border:1px solid #e8ecf3;border-radius:13px;padding:12px 13px;box-shadow:0 4px 12px rgba(20,30,60,.04)}
.sstat b{display:block;font-size:17px;font-weight:800;color:var(--ink)}
.sstat span{font-size:10px;color:var(--ink-3)}
.screen-list{padding:8px 16px 16px;flex:1;background:#f6f8fc}
.slist-title{font-size:11px;color:var(--ink-3);font-weight:700;margin:6px 0 10px;letter-spacing:.04em}
.sitem{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #e8ecf3;border-radius:12px;padding:10px 11px;margin-bottom:8px}
.sdot{width:8px;height:8px;border-radius:50%;flex:none}
.sitem div{flex:1;min-width:0}
.sitem b{display:block;font-size:11px;font-weight:700;color:var(--ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sitem small{font-size:9px;color:var(--ink-3)}
.sitem strong{font-size:11px;color:var(--green);white-space:nowrap}
.float-chip{position:absolute;display:inline-flex;align-items:center;gap:8px;background:#fff;border:1px solid var(--line);border-radius:14px;padding:11px 14px;font-size:12px;font-weight:600;color:var(--ink);box-shadow:0 16px 36px rgba(20,30,60,.14);z-index:2;white-space:nowrap}
.float-chip i{width:26px;height:26px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-style:normal}
.chip-1{left:0;top:110px;animation:float 6s ease-in-out infinite .6s}
.chip-1 i{background:var(--brand-soft);color:var(--brand)}
.chip-2{right:-6px;bottom:120px;animation:float 6.5s ease-in-out infinite 1.2s}
.chip-2 i{background:var(--green-soft);color:var(--green)}

/* ===== 下载区 ===== */
.dl-sec{padding:88px 0 92px}
.dl-head{text-align:center;margin-bottom:38px}
.dl-head .kicker{font-size:12px;font-weight:700;letter-spacing:.16em;color:var(--brand);text-transform:uppercase}
.dl-head h2{font-size:34px;font-weight:800;letter-spacing:-.02em;margin:10px 0 8px}
.dl-head p{color:var(--ink-2);font-size:15px}
.dl-card{position:relative;max-width:780px;margin:0 auto;background:#fff;border:1px solid var(--line);border-radius:26px;box-shadow:var(--sh-lg);padding:30px 32px;display:flex;align-items:center;gap:26px;overflow:hidden}
.dl-card::before{content:"";position:absolute;left:0;top:0;bottom:0;width:5px;background:linear-gradient(180deg,var(--green-2),var(--green))}
.dl-icon{flex:none;width:76px;height:76px;border-radius:22px;background:var(--green-soft);color:var(--green);display:flex;align-items:center;justify-content:center}
.dl-info{flex:1;min-width:0}
.dl-info h3{font-size:21px;font-weight:800;margin-bottom:4px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.dl-tag{font-size:11px;font-weight:700;color:var(--green);background:var(--green-soft);border-radius:6px;padding:3px 8px}
.dl-info p{font-size:14px;color:var(--ink-2);margin-top:6px}
.dl-meta{display:flex;gap:16px;flex-wrap:wrap;margin-top:14px}
.dl-meta span{display:inline-flex;align-items:center;gap:6px;font-size:12px;color:var(--ink-3)}
.dl-meta svg{color:var(--green)}
.dl-action{flex:none;display:flex;flex-direction:column;align-items:center;gap:10px;width:190px}
.btn-dl{display:flex;align-items:center;justify-content:center;gap:10px;width:100%;height:54px;border-radius:14px;font-size:15px;font-weight:700;color:#fff;background:linear-gradient(135deg,var(--green-2),var(--green));box-shadow:0 12px 26px rgba(22,163,74,.28);transition:all .2s}
.btn-dl:hover{transform:translateY(-2px);box-shadow:0 18px 32px rgba(22,163,74,.36)}
.dl-action small{font-size:11px;color:var(--ink-3)}

/* ===== 功能亮点 ===== */
.feature-sec{padding:84px 0;background:var(--canvas);border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.feature-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-top:38px}
.feature{background:#fff;border:1px solid var(--line);border-radius:18px;padding:26px 22px;box-shadow:var(--sh);transition:transform .25s,box-shadow .25s}
.feature:hover{transform:translateY(-5px);box-shadow:0 18px 40px rgba(20,30,60,.12)}
.feature .fi{width:46px;height:46px;border-radius:14px;display:flex;align-items:center;justify-content:center;margin-bottom:18px}
.feature h3{font-size:15px;font-weight:800;margin-bottom:7px}
.feature p{font-size:13px;color:var(--ink-2);line-height:1.7}
.f1 .fi{background:var(--brand-soft);color:var(--brand)}
.f2 .fi{background:#fff4e4;color:#e8902c}
.f3 .fi{background:var(--green-soft);color:var(--green)}
.f4 .fi{background:#f0ebff;color:#7c5ce0}

/* ===== 安装说明 ===== */
.note{padding:78px 0}
.note-grid{display:grid;grid-template-columns:1fr 1.1fr;gap:56px;align-items:center}
.note h2{font-size:32px;font-weight:800;letter-spacing:-.02em;margin-bottom:14px}
.note p{color:var(--ink-2);font-size:15px;line-height:1.85}
.note-list{display:grid;gap:14px}
.note-item{display:flex;gap:16px;align-items:flex-start;background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px 20px;box-shadow:var(--sh)}
.note-item i{flex:none;width:32px;height:32px;border-radius:10px;background:var(--brand-soft);color:var(--brand);font-style:normal;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center}
.note-item b{font-size:14px;display:block;margin-bottom:3px}
.note-item span{font-size:13px;color:var(--ink-2);line-height:1.65}

/* ===== 页脚 ===== */
.footer{background:var(--side);color:#94a0b4;padding:34px 0 28px}
.footer-in{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:18px}
.footer .brand img{width:32px;height:32px}
.footer .brand-txt b{color:#fff;font-size:16px}
.footer .brand-txt small{color:#758199}
.footer p{font-size:12px;color:#758199}
.footer a{font-size:12px}
.footer a:hover{color:#fff}

@media(max-width:1000px){
  .hero-in{grid-template-columns:1fr;gap:30px;padding-top:64px;padding-bottom:72px;text-align:center}
  .hero-lead{margin:0 auto}
  .hero-tips,.hero-cta{justify-content:center}
  .phone-stage{margin-top:10px}
  .feature-grid{grid-template-columns:repeat(2,1fr)}
  .note-grid{grid-template-columns:1fr;gap:32px}
}
@media(max-width:640px){
  .wrap,.nav-in{padding:0 18px}
  .nav-back{font-size:0}
  .nav-back svg{width:20px;height:20px}
  .hero h1{font-size:38px}
  .hero-tips span{font-size:12px}
  .phone-stage{transform:scale(.92)}
  .chip-1{left:-8px}.chip-2{right:-8px}
  .dl-card{flex-direction:column;text-align:center;padding:28px 22px;gap:20px}
  .dl-info h3{justify-content:center}
  .dl-meta{justify-content:center}
  .dl-action{width:100%}
  .feature-grid{grid-template-columns:1fr}
  .dl-head h2,.note h2{font-size:27px}
}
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
    <div class="hero-copy">
      <span class="eyebrow"><span class="dot"></span>记工 Android 客户端</span>
      <h1>把工地装进口袋，<br><span class="hl">随时记一笔</span></h1>
      <p class="hero-lead">在工地用手机记工、拍照、查账，回到办公室在电脑上对账结算。一个账号，手机和电脑数据实时打通。</p>
      <div class="hero-tips">
        <span><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>与网页端实时同步</span>
        <span><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>同一账号通用</span>
        <span><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>设备指纹解锁</span>
      </div>
      <div class="hero-cta">
        <a class="btn-hero" href="https://jigong.qinghui.cc.cd:8443/downloads/jigong.apk">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>下载安卓版
        </a>
        <span class="hero-note">扫码或点击即可安装 · <b>免费使用</b></span>
      </div>
    </div>

    <div class="phone-stage">
      <div class="float-chip chip-1"><i><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 12a8 8 0 0 1 8-8M20 12a8 8 0 0 1-8 8"/><path d="M12 8v4l3 2"/></svg></i>数据实时同步</div>
      <div class="phone">
        <div class="screen">
          <div class="screen-head">
            <div class="sh-top"><span class="sh-title">记工</span><span class="sh-avatar"></span></div>
            <div class="sh-label">本月累计工时</div>
            <div class="sh-num">126.5<span>小时</span></div>
            <div class="sh-sub">较上月 +12.5% · 保持得不错</div>
          </div>
          <div class="screen-stats">
            <div class="sstat"><b>28 天</b><span>出勤天数</span></div>
            <div class="sstat"><b>¥8,420</b><span>预计工资</span></div>
          </div>
          <div class="screen-list">
            <div class="slist-title">最近记工</div>
            <div class="sitem"><span class="sdot" style="background:#22c55e"></span><div><b>中建三局 · 点工</b><small>今天 08:30</small></div><strong>+9h</strong></div>
            <div class="sitem"><span class="sdot" style="background:#2f6be6"></span><div><b>砌墙计件 · 三层</b><small>昨天 14:10</small></div><strong>+320 块</strong></div>
            <div class="sitem"><span class="sdot" style="background:#e8902c"></span><div><b>加班 · 夜间施工</b><small>12月18日 20:00</small></div><strong>+3h</strong></div>
          </div>
        </div>
      </div>
      <div class="float-chip chip-2"><i><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h4l2-3h4l2 3h4v12H4z"/><circle cx="12" cy="13" r="3.5"/></svg></i>现场拍照留证</div>
    </div>
  </div>
</section>

<!-- ============ 安卓下载 ============ -->
<section class="dl-sec">
  <div class="wrap">
    <div class="dl-head">
      <div class="kicker">Android Download</div>
      <h2>下载「记工」安卓版</h2>
      <p>下载 APK 安装包后直接安装，安卓手机与平板均可使用。</p>
    </div>
    <div class="dl-card">
      <div class="dl-icon">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M6 9h12v8a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V9z"/><path d="M3 10v6a1.5 1.5 0 0 0 3 0v-6a1.5 1.5 0 0 0-3 0zM18 10v6a1.5 1.5 0 0 0 3 0v-6a1.5 1.5 0 0 0-3 0z"/><path d="M7 9a5 5 0 0 1 10 0M8.5 5.5 7 3.6M15.5 5.5 17 3.6"/><circle cx="9.5" cy="13" r=".7" fill="currentColor" stroke="none"/><circle cx="14.5" cy="13" r=".7" fill="currentColor" stroke="none"/></svg>
      </div>
      <div class="dl-info">
        <h3>记工 App <span class="dl-tag">官方安装包</span></h3>
        <p>工地记工、考勤、付款、对账，一部手机全搞定。</p>
        <div class="dl-meta">
          <span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>安全无广告</span>
          <span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>与网页端数据互通</span>
          <span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>免费使用</span>
        </div>
      </div>
      <div class="dl-action">
        <a class="btn-dl" href="https://jigong.qinghui.cc.cd:8443/downloads/jigong.apk">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>下载 APK
        </a>
        <small>支持 Android 6.0 及以上</small>
      </div>
    </div>
  </div>
</section>

<!-- ============ 功能亮点 ============ -->
<section class="feature-sec">
  <div class="wrap">
    <div class="dl-head">
      <div class="kicker">Why Jigong</div>
      <h2>工地上的事，手机里都能办</h2>
      <p>不用再靠纸笔记账，也不用月底翻聊天记录对工钱。</p>
    </div>
    <div class="feature-grid">
      <div class="feature f1">
        <div class="fi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg></div>
        <h3>随手记工</h3>
        <p>点工、计件、加班，几秒钟记一笔，工时自动汇总。</p>
      </div>
      <div class="feature f2">
        <div class="fi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h4l2-3h4l2 3h4v12H4z"/><circle cx="12" cy="13" r="3.5"/></svg></div>
        <h3>拍照留证</h3>
        <p>现场照片直接附在记工记录上，结算时有凭有据。</p>
      </div>
      <div class="feature f3">
        <div class="fi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 6h18v14H3zM3 10h18M8 15h3"/></svg></div>
        <h3>对账结算</h3>
        <p>按人、按项目自动汇总工时和工钱，月底对账不扯皮。</p>
      </div>
      <div class="feature f4">
        <div class="fi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M17 2H7a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2zM12 18h.01"/></svg></div>
        <h3>多端同步</h3>
        <p>手机上记、电脑上查，同一账号数据实时互通。</p>
      </div>
    </div>
  </div>
</section>

<!-- ============ 安装说明 ============ -->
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

</body>
</html>
