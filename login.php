<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/schema.php';

if (current_uid()) {
    header('Location: index.php');
    exit;
}
try { ensure_schema(); } catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#ffffff">
<title>记工 · 工地记工管理平台</title>
<style>
:root{
  --brand:#2f6be6; --brand-deep:#1f4fbc; --brand-soft:#eaf1ff; --brand-line:#cddcff;
  --accent:#e8902c; --accent-soft:#fff4e4;
  --ink:#1d2433; --ink-2:#566074; --ink-3:#98a2b3;
  --line:#e7eaf0; --canvas:#f4f6fa; --surface:#fff; --surface-2:#f8fafc;
  --side:#111827; --side-deep:#0b1220;
  --r-sm:10px; --r:16px; --r-lg:24px;
  --sh-sm:0 2px 8px rgba(16,24,40,.05);
  --sh:0 12px 32px rgba(16,24,40,.09);
  --sh-lg:0 28px 70px rgba(16,24,40,.16);
  --max:1180px;
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{
  font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Hiragino Sans GB","Microsoft YaHei",sans-serif;
  color:var(--ink);background:var(--surface);line-height:1.6;
  -webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility;
}
a{color:inherit;text-decoration:none}
button{font-family:inherit;border:0;background:none;cursor:pointer;color:inherit}
img{display:block;max-width:100%}
.wrap{max-width:var(--max);margin:0 auto;padding:0 32px}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}

/* ============ 顶部导航 ============ */
.nav{position:sticky;top:0;z-index:50;background:rgba(255,255,255,.86);backdrop-filter:saturate(160%) blur(14px);border-bottom:1px solid transparent;transition:border-color .25s,box-shadow .25s}
.nav.scrolled{border-color:var(--line);box-shadow:0 4px 18px rgba(16,24,40,.05)}
.nav-in{max-width:var(--max);margin:0 auto;padding:0 32px;height:72px;display:flex;align-items:center;justify-content:space-between}
.brand{display:flex;align-items:center;gap:11px}
.brand img{width:38px;height:38px;border-radius:10px}
.brand-txt{display:flex;flex-direction:column;line-height:1.15}
.brand-txt b{font-size:19px;letter-spacing:.14em;font-weight:800}
.brand-txt small{font-size:11px;color:var(--ink-3);letter-spacing:.06em;margin-top:3px}
.nav-links{display:flex;align-items:center;gap:34px;margin-left:auto;margin-right:34px}
.nav-links a{font-size:14px;color:var(--ink-2);transition:color .2s}
.nav-links a:hover{color:var(--brand)}
.nav-actions{display:flex;align-items:center;gap:18px}
.link-reg{font-size:14px;color:var(--ink-2)}
.link-reg:hover{color:var(--brand)}
.btn-login{font-size:14px;font-weight:600;color:var(--brand);border:1.5px solid var(--brand-line);background:var(--brand-soft);padding:9px 22px;border-radius:999px;transition:all .2s}
.btn-login:hover{background:var(--brand);color:#fff;border-color:var(--brand);transform:translateY(-1px);box-shadow:0 6px 16px rgba(47,107,230,.25)}
.btn-download{display:inline-flex;align-items:center;gap:7px;font-size:14px;font-weight:600;color:var(--ink);border:1.5px solid var(--line);background:#fff;padding:8px 17px;border-radius:999px;transition:all .2s}
.btn-download:hover{border-color:var(--brand-line);color:var(--brand);background:var(--brand-soft);transform:translateY(-1px)}
.menu-btn{display:none;width:40px;height:40px;align-items:center;justify-content:center;border-radius:10px}

/* ============ Hero ============ */
.hero{position:relative;overflow:hidden;background:
  radial-gradient(900px 480px at 82% -8%,#e7efff 0%,rgba(231,239,255,0) 62%),
  radial-gradient(620px 420px at 4% 100%,#fff6e9 0%,rgba(255,246,233,0) 60%),
  #fff}
.hero-in{display:grid;grid-template-columns:1fr 1.08fr;gap:56px;align-items:center;padding-top:78px;padding-bottom:96px}
.eyebrow{display:inline-flex;align-items:center;gap:9px;font-size:13px;font-weight:600;color:var(--brand);background:var(--brand-soft);border:1px solid var(--brand-line);padding:6px 14px;border-radius:999px;letter-spacing:.03em}
.eyebrow .dot{width:6px;height:6px;border-radius:50%;background:var(--brand)}
.hero h1{font-size:clamp(40px,4.4vw,60px);line-height:1.16;letter-spacing:-.02em;font-weight:800;margin:22px 0 8px}
.hero h1 .hl{position:relative;color:var(--brand-deep);white-space:nowrap}
.hero h1 .hl::after{content:"";position:absolute;left:2px;right:2px;bottom:4px;height:12px;background:var(--accent);opacity:.22;border-radius:4px;z-index:-1}
.hero-lead{font-size:17px;color:var(--ink-2);max-width:470px;margin-top:20px;line-height:1.85}
.hero-cta{display:flex;align-items:center;gap:14px;margin-top:34px}
.btn-primary{display:inline-flex;align-items:center;justify-content:center;gap:8px;font-size:15px;font-weight:600;color:#fff;background:var(--brand);padding:14px 28px;border-radius:12px;box-shadow:0 10px 24px rgba(47,107,230,.26);transition:all .2s}
.btn-primary:hover{background:var(--brand-deep);transform:translateY(-2px);box-shadow:0 14px 30px rgba(47,107,230,.34)}
.btn-ghost{display:inline-flex;align-items:center;gap:7px;font-size:15px;font-weight:600;color:var(--ink-2);padding:13px 18px;border-radius:12px;transition:all .2s}
.btn-ghost:hover{color:var(--brand);background:var(--brand-soft)}
.btn-ghost svg{transition:transform .2s}
.btn-ghost:hover svg{transform:translateX(3px)}
.hero-trust{display:flex;flex-wrap:wrap;gap:20px;margin-top:38px;padding-top:24px;border-top:1px solid var(--line)}
.hero-trust div{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ink-2)}
.hero-trust svg{color:var(--brand);flex:none}

/* ---- Hero 产品示意 ---- */
.showcase{position:relative;min-height:470px}
.window{position:relative;z-index:2;background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);box-shadow:var(--sh-lg);overflow:hidden;transform:rotate(-1.1deg)}
.win-bar{height:44px;background:#f7f9fc;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:7px;padding:0 16px}
.win-dot{width:10px;height:10px;border-radius:50%;background:#e2e6ee}
.win-dot:nth-child(1){background:#f08a86}.win-dot:nth-child(2){background:#f0c274}.win-dot:nth-child(3){background:#8fd0a5}
.win-url{margin-left:12px;font-size:11px;color:var(--ink-3);background:#eef1f6;padding:4px 14px;border-radius:6px}
.win-body{display:flex;min-height:380px}
.win-side{width:118px;background:linear-gradient(180deg,#182132,#0d1524);padding:16px 12px;flex:none}
.ws-logo{display:flex;align-items:center;gap:7px;color:#fff;font-size:12px;font-weight:700;margin-bottom:20px}
.ws-logo i{width:20px;height:20px;border-radius:6px;background:var(--brand);display:block}
.ws-item{display:flex;align-items:center;gap:8px;color:#8b98ad;font-size:11px;padding:8px 9px;border-radius:7px;margin-bottom:5px}
.ws-item.on{background:rgba(47,107,230,.22);color:#dce8ff}
.ws-item i{width:13px;height:13px;border-radius:3px;border:1.5px solid currentColor;opacity:.8}
.ws-item.on i{background:#7fa4ff;border-color:#7fa4ff}
.win-main{flex:1;padding:18px 20px;background:#fbfcfe;min-width:0}
.wm-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.wm-head b{font-size:15px}
.wm-pill{font-size:10px;color:var(--ink-2);border:1px solid var(--line);background:#fff;padding:4px 10px;border-radius:6px}
.wm-cards{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:14px}
.wm-card{background:#fff;border:1px solid var(--line);border-radius:9px;padding:9px 10px}
.wm-card span{display:block;font-size:9px;color:var(--ink-3);white-space:nowrap}
.wm-card b{display:block;font-size:14px;margin-top:3px;font-variant-numeric:tabular-nums}
.wm-card.money b{color:var(--accent)}
.wm-card.left b{color:var(--danger,#e5484d)}
.wm-table{background:#fff;border:1px solid var(--line);border-radius:9px;overflow:hidden}
.wm-tr{display:grid;grid-template-columns:1.4fr .7fr 1fr 1fr 1fr;padding:8px 11px;font-size:10px;border-bottom:1px solid var(--line);align-items:center}
.wm-tr.head{background:#f5f7fb;color:var(--ink-3);font-size:9px}
.wm-tr span:not(:first-child){text-align:right;font-variant-numeric:tabular-nums}
.wm-tr .num{color:var(--accent)}
.wm-tr:last-child{border-bottom:0}
.ava{display:inline-block;width:17px;height:17px;line-height:17px;text-align:center;border-radius:50%;background:var(--brand-soft);color:var(--brand);font-size:9px;margin-right:6px}
.phone{position:absolute;z-index:3;right:-18px;bottom:-38px;width:190px;background:#fff;border:7px solid #1b2333;border-radius:30px;box-shadow:0 24px 50px rgba(16,24,40,.28);overflow:hidden;transform:rotate(3deg)}
.phone-notch{position:absolute;top:0;left:50%;transform:translateX(-50%);width:62px;height:13px;background:#1b2333;border-radius:0 0 10px 10px;z-index:2}
.ph-body{padding:20px 13px 14px;background:#fbfcfe}
.ph-title{font-size:13px;font-weight:700;text-align:center;margin-bottom:14px}
.ph-field{font-size:9px;color:var(--ink-3);margin:11px 0 6px}
.ph-chips{display:flex;flex-wrap:wrap;gap:5px}
.ph-chip{font-size:9px;padding:5px 8px;border-radius:6px;background:#fff;border:1px solid var(--line);color:var(--ink-2)}
.ph-chip.on{background:var(--brand);border-color:var(--brand);color:#fff}
.ph-save{margin-top:16px;background:var(--brand);color:#fff;font-size:10px;font-weight:600;text-align:center;padding:9px;border-radius:8px}
.float-note{position:absolute;z-index:4;left:-26px;bottom:44px;background:#fff;border:1px solid var(--line);border-radius:12px;box-shadow:var(--sh);padding:11px 15px;display:flex;align-items:center;gap:9px;font-size:12px;font-weight:600;transform:rotate(-2deg)}
.float-note .ok{width:24px;height:24px;border-radius:50%;background:var(--accent-soft);color:var(--accent);display:flex;align-items:center;justify-content:center}

/* ============ 痛点带 ============ */
.pain{background:var(--canvas);border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.pain-in{display:grid;grid-template-columns:repeat(3,1fr);gap:0;padding-top:20px;padding-bottom:20px}
.pain-item{display:flex;gap:16px;align-items:flex-start;padding:18px 26px;border-right:1px solid var(--line)}
.pain-item:first-child{padding-left:0}
.pain-item:last-child{border-right:0;padding-right:0}
.pain-ico{flex:none;width:42px;height:42px;border-radius:12px;background:#fff;border:1px solid var(--line);display:flex;align-items:center;justify-content:center;color:var(--brand)}
.pain-item h4{font-size:14px;margin-bottom:4px}
.pain-item p{font-size:13px;color:var(--ink-2);line-height:1.6}

/* ============ 功能区 ============ */
.section{padding:104px 0}
.section-head{text-align:center;max-width:640px;margin:0 auto 54px}
.sec-tag{font-size:12px;font-weight:700;color:var(--brand);letter-spacing:.16em;text-transform:uppercase}
.section-head h2{font-size:clamp(28px,3vw,38px);font-weight:800;letter-spacing:-.02em;margin:12px 0 14px}
.section-head p{font-size:16px;color:var(--ink-2)}
.feat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
.feat{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:26px 22px 24px;transition:all .28s;position:relative;overflow:hidden}
.feat::before{content:"";position:absolute;left:0;top:0;width:100%;height:3px;background:var(--brand);transform:scaleX(0);transition:transform .28s;transform-origin:left}
.feat:hover{transform:translateY(-6px);border-color:var(--brand-line);box-shadow:var(--sh)}
.feat:hover::before{transform:scaleX(1)}
.feat-ico{width:46px;height:46px;border-radius:13px;background:var(--brand-soft);color:var(--brand);display:flex;align-items:center;justify-content:center;margin-bottom:18px}
.feat:nth-child(4n+2) .feat-ico{background:var(--accent-soft);color:var(--accent)}
.feat:nth-child(4n+3) .feat-ico{background:#eaf8f0;color:#16a34a}
.feat h3{font-size:16px;margin-bottom:8px}
.feat p{font-size:13px;color:var(--ink-2);line-height:1.7}

/* ============ 双端同步（深色） ============ */
.dual{background:linear-gradient(160deg,#111827 0%,#0b1220 100%);color:#fff;position:relative;overflow:hidden}
.dual::before{content:"";position:absolute;width:760px;height:760px;border-radius:50%;background:radial-gradient(circle,rgba(47,107,230,.22) 0%,rgba(47,107,230,0) 68%);right:-160px;top:-260px}
.dual-in{display:grid;grid-template-columns:1fr 1.15fr;gap:70px;align-items:center;position:relative}
.dual .sec-tag{color:#8fb2ff}
.dual h2{font-size:clamp(28px,3vw,38px);font-weight:800;letter-spacing:-.02em;margin:12px 0 18px}
.dual p{color:#aeb9cc;font-size:16px;line-height:1.85;max-width:460px}
.dual-list{margin-top:26px;display:flex;flex-direction:column;gap:14px}
.dual-list div{display:flex;gap:11px;align-items:center;font-size:14px;color:#dfe6f2}
.dual-list svg{color:#7fa4ff;flex:none}
.devices{display:flex;align-items:center;justify-content:center;gap:26px;min-height:340px}
.dev{background:#fff;border-radius:18px;box-shadow:0 24px 60px rgba(0,0,0,.4);overflow:hidden;color:var(--ink)}
.dev-web{width:390px;transform:rotate(-2deg)}
.dev-web .win-bar{height:32px}
.dev-web .win-body{min-height:210px}
.dev-web .win-side{width:80px;padding:12px 8px}
.dev-web .ws-item{font-size:8px;padding:6px}
.dev-web .wm-cards{grid-template-columns:repeat(2,1fr)}
.dev-web .wm-tr{font-size:9px;grid-template-columns:1.4fr .8fr 1fr 1fr}
.dev-phone{width:172px;border:6px solid #2a3446;transform:rotate(3deg);align-self:flex-end;margin-bottom:10px}
.sync-badge{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);z-index:5;background:#fff;color:var(--brand);font-size:12px;font-weight:700;padding:10px 16px;border-radius:999px;box-shadow:0 10px 30px rgba(0,0,0,.3);display:flex;align-items:center;gap:7px;white-space:nowrap}

/* ============ 流程 ============ */
.steps{background:var(--surface-2)}
.step-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:22px;position:relative}
.step{position:relative;padding-top:8px}
.step-num{width:44px;height:44px;border-radius:14px;background:var(--brand);color:#fff;font-size:17px;font-weight:800;display:flex;align-items:center;justify-content:center;margin-bottom:18px;box-shadow:0 8px 18px rgba(47,107,230,.24)}
.step:nth-child(2) .step-num{background:var(--brand-deep)}
.step:nth-child(3) .step-num{background:var(--accent)}
.step:nth-child(4) .step-num{background:var(--ink)}
.step h3{font-size:16px;margin-bottom:7px}
.step p{font-size:13px;color:var(--ink-2);line-height:1.7}
.step::after{content:"";position:absolute;top:24px;left:60px;right:-14px;height:1px;border-top:1.5px dashed var(--line-strong,#d9dfe8)}
.step:last-child::after{display:none}

/* ============ 底部 CTA ============ */
.cta{padding:96px 0 104px;background:radial-gradient(700px 360px at 50% 120%,#e6efff 0%,rgba(230,239,255,0) 70%),#fff;text-align:center}
.cta h2{font-size:clamp(30px,3.4vw,44px);font-weight:800;letter-spacing:-.02em}
.cta p{font-size:17px;color:var(--ink-2);margin:16px auto 30px;max-width:520px}
.cta .btn-primary{padding:16px 38px;font-size:16px}
.cta small{display:block;color:var(--ink-3);font-size:12px;margin-top:18px}

/* ============ 页脚 ============ */
.footer{background:var(--side);color:#94a0b4;padding:38px 0 30px}
.footer-in{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:20px}
.footer .brand img{width:32px;height:32px}
.footer .brand-txt b{color:#fff;font-size:16px}
.footer .brand-txt small{color:#758199}
.footer p{font-size:12px;color:#758199}
.footer-links{display:flex;gap:20px;font-size:12px}
.footer-links a:hover{color:#fff}

/* ============ 登录弹窗 ============ */
.mask{position:fixed;inset:0;background:rgba(13,21,36,.55);backdrop-filter:blur(4px);z-index:100;display:none;align-items:center;justify-content:center;padding:20px}
.mask.show{display:flex;animation:fade .2s ease}
@keyframes fade{from{opacity:0}to{opacity:1}}
.modal{background:#fff;width:100%;max-width:396px;border-radius:22px;box-shadow:var(--sh-lg);padding:34px 34px 30px;position:relative;animation:pop .28s cubic-bezier(.2,.8,.2,1)}
@keyframes pop{from{opacity:0;transform:translateY(16px) scale(.97)}to{opacity:1;transform:none}}
.modal-close{position:absolute;right:18px;top:16px;width:32px;height:32px;border-radius:9px;color:var(--ink-3);display:flex;align-items:center;justify-content:center}
.modal-close:hover{background:var(--canvas);color:var(--ink)}
.modal-logo{display:flex;align-items:center;gap:11px;margin-bottom:24px}
.modal-logo img{width:40px;height:40px;border-radius:10px}
.modal-logo b{font-size:18px;letter-spacing:.14em}
.modal h3{font-size:22px;margin-bottom:6px}
.modal .sub{font-size:13px;color:var(--ink-3);margin-bottom:24px}
.modal .field{margin-bottom:16px}
.modal label{display:block;font-size:12px;color:var(--ink-2);margin-bottom:7px;font-weight:600}
.modal input{width:100%;height:46px;border:1.5px solid var(--line);border-radius:11px;padding:0 14px;font-size:14px;outline:none;transition:border-color .2s,box-shadow .2s}
.modal input:focus{border-color:var(--brand);box-shadow:0 0 0 3px var(--brand-soft)}
.modal .btn-primary{width:100%;height:48px;margin-top:8px}
.modal .switch{text-align:center;font-size:13px;color:var(--ink-3);margin-top:18px}
.modal .switch a{color:var(--brand);font-weight:600}
.toast{position:fixed;left:50%;bottom:34px;transform:translate(-50%,20px);background:rgba(29,36,51,.94);color:#fff;font-size:13px;padding:11px 20px;border-radius:10px;opacity:0;pointer-events:none;transition:all .25s;z-index:200}
.toast.show{opacity:1;transform:translate(-50%,0)}

/* ============ 响应式 ============ */
.reveal{opacity:0;transform:translateY(22px);transition:opacity .7s ease,transform .7s cubic-bezier(.2,.7,.2,1)}
.reveal.in{opacity:1;transform:none}
@media (prefers-reduced-motion:reduce){.reveal{opacity:1;transform:none;transition:none}html{scroll-behavior:auto}}
@media(max-width:1020px){
  .hero-in{grid-template-columns:1fr;gap:48px;padding-top:56px;padding-bottom:72px}
  .hero-copy{order:1}.showcase{order:2;min-height:440px;margin:0 auto;width:100%;max-width:560px}
  .feat-grid{grid-template-columns:repeat(2,1fr)}
  .dual-in{grid-template-columns:1fr;gap:44px}
  .devices{max-width:560px}
}
@media(max-width:760px){
  .wrap,.nav-in{padding:0 20px}
  .nav-links{display:none;position:absolute;top:72px;left:0;right:0;flex-direction:column;gap:0;background:#fff;border-bottom:1px solid var(--line);box-shadow:var(--sh);padding:8px 20px 14px}
  .nav-links a{padding:11px 2px;font-size:15px;border-bottom:1px solid var(--line)}
  .nav-links a:last-child{border-bottom:0}
  .nav.menu-open .nav-links{display:flex}
  .link-reg{display:none}
  .menu-btn{display:flex}
  .hero h1{font-size:38px}
  .hero-lead{font-size:15px}
  .showcase{min-height:390px}
  .window{transform:none}
  .phone{width:150px;right:-6px;bottom:-26px}
  .float-note{left:-8px;bottom:26px;font-size:11px;padding:9px 11px}
  .pain-in{grid-template-columns:1fr}
  .pain-item{border-right:0;border-bottom:1px solid var(--line);padding:16px 0}
  .pain-item:last-child{border-bottom:0}
  .section{padding:72px 0}
  .feat-grid{grid-template-columns:1fr}
  .step-grid{grid-template-columns:1fr 1fr;gap:28px 16px}
  .step::after{display:none}
  .dev-web{width:100%}.devices{gap:16px}.dev-phone{width:130px}
  .sync-badge{font-size:10px;padding:8px 12px}
  .footer-in{flex-direction:column;align-items:flex-start}
}
</style>
</head>
<body>

<!-- ============ 顶部导航 ============ -->
<header class="nav" id="nav">
  <div class="nav-in">
    <a class="brand" href="#top">
      <img src="images/logo.png" alt="记工">
      <span class="brand-txt"><b>记工</b><small>工地记工 · 考勤 · 结算</small></span>
    </a>
    <nav class="nav-links">
      <a href="#pain">为什么用</a>
      <a href="#features">功能</a>
      <a href="#dual">双端同步</a>
      <a href="#steps">怎么用</a>
      <a href="download.php">下载 App</a>
    </nav>
    <div class="nav-actions">
      <a class="btn-download" href="download.php">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/></svg>
        下载 App
      </a>
      <a class="link-reg" href="register.php">免费注册</a>
      <button class="btn-login" id="navLogin">登录</button>
      <button class="menu-btn" id="menuBtn" aria-label="菜单">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>
    </div>
  </div>
</header>

<!-- ============ Hero ============ -->
<section class="hero" id="top">
  <div class="wrap hero-in">
    <div class="hero-copy">
      <span class="eyebrow reveal"><span class="dot"></span>给工地班组长的一体化记工工作台</span>
      <h1 class="reveal">工地记工，<br><span class="hl">一笔就清。</span></h1>
      <p class="hero-lead reveal">记工、考勤、付款、对账一套搞定。施工一线随手记，工钱账目随时查，班组管理清清楚楚——每天记一笔，工钱不再糊涂。</p>
      <div class="hero-cta reveal">
        <button class="btn-primary" id="btnHeroLogin">立即登录
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
        <a class="btn-ghost" href="#features">看看有哪些功能
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
        <a class="btn-ghost" href="download.php">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/></svg>
          下载 App
        </a>
      </div>
      <div class="hero-trust reveal">
        <div><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>网页 + App 双端</div>
        <div><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>数据实时同步</div>
        <div><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>考勤一键导出</div>
      </div>
    </div>

    <div class="showcase reveal">
      <div class="window">
        <div class="win-bar"><span class="win-dot"></span><span class="win-dot"></span><span class="win-dot"></span><span class="win-url">工作台 · 对账</span></div>
        <div class="win-body">
          <div class="win-side">
            <div class="ws-logo"><i></i>记工</div>
            <div class="ws-item on"><i></i>首页</div>
            <div class="ws-item"><i></i>记一笔</div>
            <div class="ws-item"><i></i>付款</div>
            <div class="ws-item"><i></i>对账</div>
            <div class="ws-item"><i></i>流水</div>
            <div class="ws-item"><i></i>考勤表</div>
            <div class="ws-item"><i></i>项目管理</div>
          </div>
          <div class="win-main">
            <div class="wm-head"><b>对账</b><span class="wm-pill">城东安置房 ▾</span></div>
            <div class="wm-cards">
              <div class="wm-card"><span>工天合计</span><b>86.5</b></div>
              <div class="wm-card money"><span>金额合计</span><b>¥21,260</b></div>
              <div class="wm-card"><span>付款合计</span><b>¥13,800</b></div>
              <div class="wm-card left"><span>剩余</span><b>¥7,460</b></div>
            </div>
            <div class="wm-table">
              <div class="wm-tr head"><span>成员</span><span>工天</span><span>金额</span><span>已付</span><span>剩余</span></div>
              <div class="wm-tr"><span><i class="ava">张</i>张师傅</span><span>24.5</span><span class="num">6,125</span><span>4,000</span><span>2,125</span></div>
              <div class="wm-tr"><span><i class="ava">李</i>李师傅</span><span>22</span><span class="num">5,500</span><span>5,500</span><span>0</span></div>
              <div class="wm-tr"><span><i class="ava">王</i>王师傅</span><span>20</span><span class="num">5,000</span><span>2,800</span><span>2,200</span></div>
              <div class="wm-tr"><span><i class="ava">陈</i>陈师傅</span><span>20</span><span class="num">4,635</span><span>1,500</span><span>3,135</span></div>
            </div>
          </div>
        </div>
      </div>
      <div class="phone">
        <div class="phone-notch"></div>
        <div class="ph-body">
          <div class="ph-title">记一笔</div>
          <div class="ph-field">上班</div>
          <div class="ph-chips"><span class="ph-chip on">1个工</span><span class="ph-chip">上午</span><span class="ph-chip">下午</span><span class="ph-chip">休息</span></div>
          <div class="ph-field">加班</div>
          <div class="ph-chips"><span class="ph-chip on">无</span><span class="ph-chip">自定义</span></div>
          <div class="ph-save">保存记录</div>
        </div>
      </div>
      <div class="float-note"><span class="ok"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg></span>已记一笔，数据已同步</div>
    </div>
  </div>
</section>

<!-- ============ 痛点带 ============ -->
<section class="pain" id="pain">
  <div class="wrap pain-in">
    <div class="pain-item reveal">
      <div class="pain-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 4h16v16H4z"/><path d="M8 9h8M8 13h8M8 17h5"/></svg></div>
      <div><h4>纸质记账，容易漏、容易错</h4><p>工地上随手一记，回到办公室对不上——记工 App 让每一笔都有据可查。</p></div>
    </div>
    <div class="pain-item reveal">
      <div class="pain-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
      <div><h4>工钱说不清，对账常扯皮</h4><p>工天、金额、付款、剩余四项一屏看清，按项目统计，结算有凭有据。</p></div>
    </div>
    <div class="pain-item reveal">
      <div class="pain-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-5 6-5s6 1.7 6 5"/><path d="M17 5a3 3 0 0 1 0 6M19 15c1.5.7 2.5 2 2.5 4"/></svg></div>
      <div><h4>人多活杂，管不过来</h4><p>成员分项目管理、代班共享协作、报名免登录填写，班组管理井井有条。</p></div>
    </div>
  </div>
</section>

<!-- ============ 功能区 ============ -->
<section class="section" id="features">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="sec-tag">核心功能</span>
      <h2>一个工作台，管好一个班组</h2>
      <p>从记工到结算，从单兵到协作——工地管理需要的，这里都有。</p>
    </div>
    <div class="feat-grid">
      <div class="feat reveal">
        <div class="feat-ico"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m4 20 4.5-1 10-10-3.5-3.5-10 10L4 20z"/><path d="m13.5 6.5 3.5 3.5"/></svg></div>
        <h3>记一笔</h3><p>点工、计件、加班、备注与现场图片，随手就能记，出勤按上午 / 下午灵活选。</p>
      </div>
      <div class="feat reveal">
        <div class="feat-ico"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></div>
        <h3>流水与日历</h3><p>按时间查看每天的记录与详情，按成员、项目两层筛选，汇总实时更新。</p>
      </div>
      <div class="feat reveal">
        <div class="feat-ico"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4M8 13h3M8 17h3"/></svg></div>
        <h3>考勤表</h3><p>任意日期区间，逐人逐日展示出工与付款，一键导出 Excel / PDF。</p>
      </div>
      <div class="feat reveal">
        <div class="feat-ico"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 20V11M10 20V5M16 20v-7"/><path d="M2 20h20"/></svg></div>
        <h3>付款与对账</h3><p>按项目统计工天、金额、付款、剩余；点击成员查看逐笔明细，支持部分付款。</p>
      </div>
      <div class="feat reveal">
        <div class="feat-ico"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-5 6-5s6 1.7 6 5"/><path d="M16 5.5a3 3 0 0 1 0 5.5M18 15c2 .8 3 2.2 3 5"/></svg></div>
        <h3>成员管理</h3><p>资料、工种、工资、头像与证件照集中管理，成员按项目归属，各管各的人。</p>
      </div>
      <div class="feat reveal">
        <div class="feat-ico"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="m8.5 8 3.5 4 3.5-4M8.5 13h7M8.5 16h7"/></svg></div>
        <h3>工资设置</h3><p>按工种设置日薪与工时，记工时自动算出金额，不用再逐个手算。</p>
      </div>
      <div class="feat reveal">
        <div class="feat-ico"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.2 10.8 7.6-3.6M8.2 13.2l7.6 3.6"/></svg></div>
        <h3>共享协作</h3><p>邀请搭档代班记工，记录先进「待确认」，你点头后才计入流水与结算。</p>
      </div>
      <div class="feat reveal">
        <div class="feat-ico"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M10 13a5 5 0 0 0 7 .5l2-2a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7-.5l-2 2a5 5 0 0 0 7 7l1-1"/></svg></div>
        <h3>报名链接</h3><p>按项目生成填写地址，工友免登录填资料，班组长确认后才成为正式成员。</p>
      </div>
    </div>
  </div>
</section>

<!-- ============ 双端同步 ============ -->
<section class="dual" id="dual">
  <div class="wrap dual-in">
    <div class="reveal">
      <span class="sec-tag">网页 + App</span>
      <h2>工地手机上记，<br>办公室电脑上算</h2>
      <p>网页端和 Android App 共用一套账号与数据库。现场随手记一笔，回到工位打开网页就能对账、导出、结算——两端数据实时同步，不用来回倒腾。</p>
      <div class="dual-list">
        <div><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>同一账号，项目 / 成员 / 记录全部共用</div>
        <div><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>网页端考勤表支持导出 Excel / PDF</div>
        <div><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="m5 12 4 4L19 6"/></svg>App 支持设备指纹解锁，打开更快</div>
      </div>
    </div>
    <div class="devices reveal">
      <div class="dev dev-web">
        <div class="win-bar"><span class="win-dot"></span><span class="win-dot"></span><span class="win-dot"></span><span class="win-url">工作台</span></div>
        <div class="win-body">
          <div class="win-side"><div class="ws-logo"><i></i>记工</div><div class="ws-item on"><i></i>首页</div><div class="ws-item"><i></i>记一笔</div><div class="ws-item"><i></i>对账</div><div class="ws-item"><i></i>考勤</div></div>
          <div class="win-main"><div class="wm-head"><b>对账</b><span class="wm-pill">所有项目 ▾</span></div><div class="wm-cards"><div class="wm-card"><span>工天合计</span><b>86.5</b></div><div class="wm-card money"><span>金额合计</span><b>¥21,260</b></div></div><div class="wm-table"><div class="wm-tr head"><span>成员</span><span>工天</span><span>金额</span><span>付款</span></div><div class="wm-tr"><span><i class="ava">张</i>张师傅</span><span>24.5</span><span class="num">6,125</span><span>4,000</span></div><div class="wm-tr"><span><i class="ava">李</i>李师傅</span><span>22</span><span class="num">5,500</span><span>5,500</span></div></div></div>
        </div>
      </div>
      <div class="dev dev-phone">
        <div class="phone-notch"></div>
        <div class="ph-body"><div class="ph-title">记一笔</div><div class="ph-field">上班</div><div class="ph-chips"><span class="ph-chip on">1个工</span><span class="ph-chip">上午</span><span class="ph-chip">下午</span></div><div class="ph-field">加班</div><div class="ph-chips"><span class="ph-chip on">无</span><span class="ph-chip">自定义</span></div><div class="ph-save">保存记录</div></div>
      </div>
      <div class="sync-badge"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 12a8 8 0 0 1-14 5M4 12a8 8 0 0 1 14-5"/><path d="M18 17v-4h-4M6 7v4h4"/></svg>实时同步</div>
    </div>
  </div>
</section>

<!-- ============ 流程 ============ -->
<section class="section steps" id="steps">
  <div class="wrap">
    <div class="section-head reveal"><span class="sec-tag">快速上手</span><h2>四步，把班组账目管起来</h2><p>不用培训，看懂就会用——今天就能把纸质本子换掉。</p></div>
    <div class="step-grid">
      <div class="step reveal"><div class="step-num">1</div><h3>注册登录</h3><p>用手机号注册账号，网页端和 App 通用。</p></div>
      <div class="step reveal"><div class="step-num">2</div><h3>建项目、加成员</h3><p>建好项目，添加工人并设置工种工资，也能发报名链接让工友自填。</p></div>
      <div class="step reveal"><div class="step-num">3</div><h3>每天记一笔</h3><p>在工地用 App 随手记点工、计件、加班，现场照片也能存。</p></div>
      <div class="step reveal"><div class="step-num">4</div><h3>对账、付款、导出</h3><p>按项目看工天金额，登记付款，考勤表一键导出交给财务。</p></div>
    </div>
  </div>
</section>

<!-- ============ 底部 CTA ============ -->
<section class="cta">
  <div class="wrap reveal">
    <h2>今天起，工钱不再糊涂</h2>
    <p>把记工、考勤、结算交给「记工」，你把精力留给工地。</p>
    <button class="btn-primary" id="ctaLogin">立即登录
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
    </button>
    <small>还没有账号？<a href="register.php" class="link-reg" style="color:var(--brand);font-weight:600;font-size:12px">免费注册</a></small>
    <div style="margin-top:22px;font-size:13px;color:var(--ink-2)">想装到手机上？<a href="download.php" style="color:var(--brand);font-weight:600">前往下载 App →</a></div>
  </div>
</section>

<!-- ============ 页脚 ============ -->
<footer class="footer">
  <div class="wrap footer-in">
    <a class="brand" href="#top"><img src="images/logo.png" alt="记工"><span class="brand-txt"><b>记工</b><small>每天记一笔，工钱不再糊涂</small></span></a>
    <p>工地记工 · 考勤 · 付款 · 对账 一体化工作台</p>
    <div class="footer-links"><a href="#features">功能</a><a href="#dual">双端同步</a><a href="#steps">使用流程</a><a href="download.php">下载 App</a></div>
  </div>
</footer>

<!-- ============ 登录弹窗 ============ -->
<div class="mask" id="mask">
  <div class="modal" role="dialog" aria-modal="true" aria-label="登录">
    <button class="modal-close" id="closeModal" aria-label="关闭"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
    <div class="modal-logo"><img src="images/logo.png" alt="记工"><b>记 工</b></div>
    <h3>登录工作台</h3>
    <p class="sub">每天记一笔，工钱不再糊涂</p>
    <form id="loginForm">
      <div class="field"><label for="account">账号</label><input id="account" class="js-field" type="text" placeholder="手机号 / 用户名" autocomplete="username"></div>
      <div class="field"><label for="password">密码</label><input id="password" class="js-field" type="password" placeholder="请输入密码" autocomplete="current-password"></div>
      <button class="btn-primary" type="button" id="btnLogin">登录</button>
    </form>
    <p class="switch">还没有账号？<a href="register.php">立即注册</a></p>
  </div>
</div>
<div class="toast" id="toast"></div>

<script src="js/common.js?v=3"></script>
<script src="js/auth.js?v=1"></script>
<script>
(function(){
  var nav=document.getElementById('nav');
  var mask=document.getElementById('mask');
  function openModal(){mask.classList.add('show');document.body.style.overflow='hidden';setTimeout(function(){document.getElementById('account').focus()},120)}
  function closeModal(){mask.classList.remove('show');document.body.style.overflow=''}
  ['navLogin','btnHeroLogin','ctaLogin'].forEach(function(id){var b=document.getElementById(id);if(b)b.addEventListener('click',openModal)});
  document.getElementById('closeModal').addEventListener('click',closeModal);
  mask.addEventListener('click',function(e){if(e.target===mask)closeModal()});
  document.addEventListener('keydown',function(e){if(e.key==='Escape')closeModal()});
  /* 回车登录：auth.js 绑定在 btnLogin 的 click 上 */
  window.onFieldEnterLast=function(){document.getElementById('btnLogin').click()};
  /* 移动端菜单 */
  var menuBtn=document.getElementById('menuBtn');
  if(menuBtn){menuBtn.addEventListener('click',function(){nav.classList.toggle('menu-open')})}
  window.addEventListener('scroll',function(){nav.classList.toggle('scrolled',window.scrollY>10)},{passive:true});
  var reveals=document.querySelectorAll('.reveal');
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(entries){entries.forEach(function(en){if(en.isIntersecting){en.target.classList.add('in');io.unobserve(en.target)}})},{threshold:.12});
    reveals.forEach(function(el){io.observe(el)});
  }else{reveals.forEach(function(el){el.classList.add('in')})}
})();
</script>
</body>
</html>
