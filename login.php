<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/schema.php';

if (current_uid()) {
    header('Location: index.php');
    exit;
}
try { ensure_schema(); } catch (Exception $e) {}
$authPopup = isset($_GET['auth']) && $_GET['auth'] === 'register' ? 'register' : 'login';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
<title>记工 · 工地记工，一笔就清</title>
<meta name="description" content="记工 —— 给工地班组长的一体化记工工作台。记工、考勤、付款、对账一套搞定，网页 + App 双端实时同步，考勤一键导出 Excel / PDF。" />
<meta name="theme-color" content="#0A0F1A" />
<style>
/* ============================================================
   记工 · Design Tokens
   ============================================================ */
:root{
  /* Brand */
  --brand:#2F6BE6;
  --brand-600:#1F4FBC;
  --brand-700:#173C93;
  --brand-300:#8FB2F7;
  --brand-100:#D6E3FF;
  --brand-50:#EAF1FF;

  /* Accent */
  --accent:#E8902C;
  --accent-400:#FFB65C;
  --accent-50:#FFF4E4;

  /* Ink / dark surfaces */
  --ink:#0A0F1A;
  --ink-2:#111827;
  --ink-3:#1B2436;

  /* Text */
  --text:#101828;
  --text-2:#475467;
  --text-3:#8A94A6;
  --text-inv:#F4F7FF;
  --text-inv-2:#A9B6CE;

  /* Surfaces */
  --paper:#FFFFFF;
  --canvas:#F6F8FC;
  --line:#E6EAF2;
  --line-dark:rgba(255,255,255,.10);

  /* Radius */
  --r-xs:8px;
  --r-sm:12px;
  --r:16px;
  --r-lg:24px;
  --r-xl:32px;

  /* Elevation */
  --sh-xs:0 1px 2px rgba(16,24,40,.06);
  --sh-sm:0 4px 12px -4px rgba(16,24,40,.10);
  --sh-md:0 16px 40px -16px rgba(16,24,40,.20);
  --sh-lg:0 40px 80px -32px rgba(16,24,40,.32);
  --sh-brand:0 14px 30px -10px rgba(47,107,230,.45);

  /* Layout */
  --max:1200px;
  --gutter:24px;
  --sec-y:120px;

  /* Type */
  --font:"Inter","PingFang SC","HarmonyOS Sans SC","Hiragino Sans GB","Microsoft YaHei",system-ui,-apple-system,"Segoe UI",sans-serif;
  --mono:"SF Mono","JetBrains Mono",ui-monospace,Menlo,Consolas,monospace;

  --ease:cubic-bezier(.16,1,.3,1);
}

/* ============================================================
   Reset
   ============================================================ */
*,*::before,*::after{box-sizing:border-box}
html{-webkit-text-size-adjust:100%;scroll-behavior:smooth;overflow-x:clip}
body{
  margin:0;
  font-family:var(--font);
  font-size:16px;
  line-height:1.65;
  color:var(--text);
  background:var(--paper);
  -webkit-font-smoothing:antialiased;
  text-rendering:optimizeLegibility;
  overflow-x:hidden;
}
img,svg{display:block;max-width:100%}
a{color:inherit;text-decoration:none}
button{font:inherit;color:inherit;border:0;background:none;cursor:pointer}
h1,h2,h3,h4,p{margin:0}
ul{margin:0;padding:0;list-style:none}
::selection{background:var(--brand);color:#fff}

:focus-visible{
  outline:2px solid var(--brand-300);
  outline-offset:3px;
  border-radius:6px;
}

/* ============================================================
   Utilities
   ============================================================ */
.wrap{width:100%;max-width:var(--max);margin-inline:auto;padding-inline:var(--gutter)}
.eyebrow{
  display:inline-flex;align-items:center;gap:8px;
  font-size:12.5px;font-weight:600;letter-spacing:.14em;text-transform:uppercase;
  color:var(--brand);
}
.eyebrow::before{
  content:"";width:22px;height:2px;border-radius:2px;background:currentColor;opacity:.55;
}
.eyebrow--inv{color:var(--brand-300)}

.sec-head{max-width:720px}
.sec-head h2{
  margin-top:18px;
  font-size:clamp(28px,3.4vw,44px);
  line-height:1.16;
  letter-spacing:-.025em;
  font-weight:800;
}
.sec-head p{
  margin-top:16px;
  font-size:clamp(15px,1.15vw,17px);
  color:var(--text-2);
  line-height:1.75;
}
.sec-head--center{margin-inline:auto;text-align:center}
.sec-head--center .eyebrow{justify-content:center}
.sec-head--center .eyebrow::before{display:none}

.num{font-variant-numeric:tabular-nums;font-feature-settings:"tnum" 1}

/* Buttons */
.btn{
  display:inline-flex;align-items:center;justify-content:center;gap:9px;
  height:50px;padding:0 26px;
  border-radius:var(--r-sm);
  font-size:15px;font-weight:650;letter-spacing:.01em;
  white-space:nowrap;
  transition:transform .25s var(--ease),box-shadow .25s var(--ease),background-color .2s ease,border-color .2s ease,color .2s ease;
}
.btn svg{width:17px;height:17px;flex:none}
.btn--primary{
  background:var(--brand);color:#fff;
  box-shadow:var(--sh-brand);
}
.btn--primary:hover{background:var(--brand-600);transform:translateY(-2px);box-shadow:0 20px 38px -12px rgba(47,107,230,.55)}
.btn--primary:active{transform:translateY(0)}
.btn--ghost{
  background:rgba(255,255,255,.06);
  color:var(--text-inv);
  border:1px solid rgba(255,255,255,.18);
  backdrop-filter:blur(8px);
}
.btn--ghost:hover{background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.32);transform:translateY(-2px)}
.btn--dark{
  background:var(--ink);color:#fff;
}
.btn--dark:hover{background:var(--ink-3);transform:translateY(-2px);box-shadow:var(--sh-md)}
.btn--outline{
  background:#fff;color:var(--text);border:1px solid var(--line);
  box-shadow:var(--sh-xs);
}
.btn--outline:hover{border-color:var(--brand-100);color:var(--brand-600);transform:translateY(-2px);box-shadow:var(--sh-sm)}
.btn--sm{height:42px;padding:0 18px;font-size:14px;border-radius:10px}

/* Reveal */
.reveal{opacity:0;transform:translateY(26px);transition:opacity .8s var(--ease),transform .8s var(--ease)}
.reveal.is-in{opacity:1;transform:none}
.reveal[data-d="1"]{transition-delay:.08s}
.reveal[data-d="2"]{transition-delay:.16s}
.reveal[data-d="3"]{transition-delay:.24s}
.reveal[data-d="4"]{transition-delay:.32s}
.reveal[data-d="5"]{transition-delay:.40s}
.reveal[data-d="6"]{transition-delay:.48s}

/* ============================================================
   Header
   ============================================================ */
.hdr{
  position:fixed;inset:0 0 auto 0;z-index:100;
  transition:background-color .35s ease,border-color .35s ease,backdrop-filter .35s ease;
  border-bottom:1px solid transparent;
}
.hdr__inner{
  display:flex;align-items:center;gap:32px;
  height:72px;
}
.hdr.is-solid{
  background:rgba(10,15,26,.82);
  backdrop-filter:blur(18px) saturate(160%);
  border-bottom-color:rgba(255,255,255,.08);
}
.brand{display:flex;align-items:center;gap:11px;flex:none}
.brand__mark{
  width:36px;height:36px;border-radius:11px;
  background:linear-gradient(150deg,var(--brand) 0%,var(--brand-600) 100%);
  display:grid;place-items:center;
  box-shadow:0 8px 18px -8px rgba(47,107,230,.9),inset 0 1px 0 rgba(255,255,255,.28);
}
.brand__mark svg{width:19px;height:19px}
.brand__txt{display:flex;flex-direction:column;line-height:1.15}
.brand__name{font-size:17px;font-weight:750;letter-spacing:.02em;color:#fff}
.brand__sub{font-size:10.5px;letter-spacing:.1em;color:var(--text-inv-2);font-weight:500}

.nav{display:flex;align-items:center;gap:4px;margin-left:8px}
.nav a{
  position:relative;
  padding:9px 14px;border-radius:9px;
  font-size:14.5px;font-weight:550;color:var(--text-inv-2);
  transition:color .2s ease,background-color .2s ease;
}
.nav a:hover{color:#fff;background:rgba(255,255,255,.07)}
.nav a.is-active{color:#fff}
.nav a.is-active::after{
  content:"";position:absolute;left:14px;right:14px;bottom:2px;height:2px;
  border-radius:2px;background:var(--brand-300);
}
.hdr__actions{display:flex;align-items:center;gap:10px;margin-left:auto}
.hdr__login{
  padding:9px 14px;border-radius:9px;font-size:14.5px;font-weight:550;color:var(--text-inv-2);
  transition:color .2s ease,background-color .2s ease;
}
.hdr__login:hover{color:#fff;background:rgba(255,255,255,.07)}

.burger{
  display:none;width:42px;height:42px;border-radius:10px;
  border:1px solid rgba(255,255,255,.16);
  align-items:center;justify-content:center;
}
.burger span{display:block;width:17px;height:1.6px;background:#fff;border-radius:2px;position:relative;transition:transform .3s var(--ease),opacity .2s ease}
.burger span::before,.burger span::after{
  content:"";position:absolute;left:0;width:17px;height:1.6px;background:#fff;border-radius:2px;
  transition:transform .3s var(--ease);
}
.burger span::before{top:-5.5px}
.burger span::after{top:5.5px}
.burger.is-open span{background:transparent}
.burger.is-open span::before{transform:translateY(5.5px) rotate(45deg)}
.burger.is-open span::after{transform:translateY(-5.5px) rotate(-45deg)}

.mnav{
  display:none;
  position:fixed;inset:72px 0 auto 0;z-index:99;
  background:rgba(10,15,26,.97);
  backdrop-filter:blur(20px);
  border-bottom:1px solid rgba(255,255,255,.08);
  padding:14px var(--gutter) 26px;
}
.mnav.is-open{display:block;animation:mnavIn .3s var(--ease)}
@keyframes mnavIn{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:none}}
.mnav a{
  display:block;padding:14px 4px;font-size:16px;font-weight:550;color:var(--text-inv);
  border-bottom:1px solid rgba(255,255,255,.07);
}
.mnav .btn{width:100%;margin-top:18px}

/* ============================================================
   Hero
   ============================================================ */
.hero{
  position:relative;
  padding:calc(72px + 84px) 0 96px;
  background:
    radial-gradient(1000px 560px at 82% -14%,rgba(47,107,230,.42),transparent 62%),
    radial-gradient(760px 460px at 4% 108%,rgba(232,144,44,.20),transparent 62%),
    var(--ink);
  color:var(--text-inv);
  overflow:hidden;
  isolation:isolate;
}
.hero::before{
  content:"";position:absolute;inset:0;z-index:-1;
  background-image:
    linear-gradient(rgba(255,255,255,.045) 1px,transparent 1px),
    linear-gradient(90deg,rgba(255,255,255,.045) 1px,transparent 1px);
  background-size:58px 58px;
  -webkit-mask-image:radial-gradient(120% 90% at 50% 0%,#000 20%,transparent 78%);
  mask-image:radial-gradient(120% 90% at 50% 0%,#000 20%,transparent 78%);
}
.hero::after{
  content:"";position:absolute;left:50%;bottom:-1px;transform:translateX(-50%);
  width:min(1400px,120%);height:180px;z-index:-1;
  background:radial-gradient(60% 100% at 50% 100%,rgba(47,107,230,.16),transparent 70%);
}
.hero__grid{
  display:grid;grid-template-columns:minmax(0,1.02fr) minmax(0,.98fr);
  gap:56px;align-items:center;
}
.hero__badge{
  display:inline-flex;align-items:center;gap:9px;
  padding:7px 14px 7px 8px;border-radius:999px;
  background:rgba(255,255,255,.06);
  border:1px solid rgba(255,255,255,.14);
  font-size:12.5px;font-weight:600;letter-spacing:.06em;color:var(--text-inv-2);
  backdrop-filter:blur(8px);
}
.hero__badge b{
  display:inline-flex;align-items:center;gap:6px;
  padding:3px 9px;border-radius:999px;
  background:rgba(47,107,230,.22);color:#BFD3FF;font-size:11.5px;font-weight:700;letter-spacing:.04em;
}
.hero__badge i{
  width:6px;height:6px;border-radius:50%;background:#4ADE80;
  box-shadow:0 0 0 3px rgba(74,222,128,.18);
  animation:pulse 2.4s ease-in-out infinite;
}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.35}}

.hero h1{
  margin-top:26px;
  font-size:clamp(38px,5.1vw,66px);
  line-height:1.06;
  letter-spacing:-.035em;
  font-weight:800;
}
.hero h1 em{
  font-style:normal;
  background:linear-gradient(96deg,#8FB2F7 0%,#C9DBFF 42%,#FFC98A 100%);
  -webkit-background-clip:text;background-clip:text;color:transparent;
}
.hero__lead{
  margin-top:22px;max-width:520px;
  font-size:clamp(15px,1.2vw,17.5px);
  line-height:1.78;color:var(--text-inv-2);
}
.hero__lead strong{color:#fff;font-weight:650}
.hero__cta{display:flex;flex-wrap:wrap;gap:12px;margin-top:34px}
.hero__trust{
  display:flex;flex-wrap:wrap;gap:10px 22px;margin-top:34px;
  padding-top:26px;border-top:1px solid rgba(255,255,255,.09);
}
.hero__trust li{
  display:flex;align-items:center;gap:8px;
  font-size:13.5px;font-weight:500;color:var(--text-inv-2);
}
.hero__trust svg{width:15px;height:15px;color:var(--brand-300);flex:none}

/* Hero visual */
.hv{position:relative;height:520px}
.hv__glow{
  position:absolute;inset:8% 4% 12% 8%;
  background:radial-gradient(closest-side,rgba(47,107,230,.55),transparent 72%);
  filter:blur(46px);z-index:0;
}
.hv__card{
  position:absolute;
  background:rgba(255,255,255,.055);
  border:1px solid rgba(255,255,255,.13);
  border-radius:var(--r-lg);
  backdrop-filter:blur(22px) saturate(150%);
  box-shadow:0 40px 80px -30px rgba(0,0,0,.75),inset 0 1px 0 rgba(255,255,255,.14);
}
.hv__main{
  top:34px;left:0;width:min(400px,100%);
  padding:20px;z-index:3;
  animation:floatA 9s ease-in-out infinite;
}
@keyframes floatA{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
.hv__head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-bottom:14px;border-bottom:1px solid rgba(255,255,255,.10)}
.hv__title{font-size:14px;font-weight:700;color:#fff;letter-spacing:.01em}
.hv__date{font-size:11.5px;color:var(--text-inv-2);margin-top:2px}
.hv__live{
  display:inline-flex;align-items:center;gap:6px;
  padding:4px 9px;border-radius:999px;
  background:rgba(74,222,128,.14);color:#86EFAC;
  font-size:10.5px;font-weight:700;letter-spacing:.06em;
}
.hv__live i{width:5px;height:5px;border-radius:50%;background:#4ADE80}

.hv__row{
  display:flex;align-items:center;gap:11px;
  padding:12px 0;border-bottom:1px dashed rgba(255,255,255,.09);
}
.hv__row:last-of-type{border-bottom:0}
.hv__av{
  width:32px;height:32px;border-radius:10px;flex:none;
  display:grid;place-items:center;
  font-size:12px;font-weight:750;color:#fff;
  background:linear-gradient(150deg,rgba(47,107,230,.85),rgba(31,79,188,.85));
}
.hv__av--o{background:linear-gradient(150deg,rgba(232,144,44,.9),rgba(196,110,20,.9))}
.hv__av--g{background:linear-gradient(150deg,rgba(74,222,128,.75),rgba(22,163,74,.85))}
.hv__who{min-width:0;flex:1}
.hv__name{font-size:13px;font-weight:650;color:#fff;line-height:1.3}
.hv__meta{font-size:11px;color:var(--text-inv-2);margin-top:2px}
.hv__amt{font-size:13.5px;font-weight:750;color:#fff;letter-spacing:-.01em}
.hv__amt small{display:block;font-size:10.5px;font-weight:500;color:var(--text-inv-2);text-align:right;margin-top:1px}

.hv__foot{
  display:flex;align-items:center;justify-content:space-between;
  margin-top:14px;padding-top:14px;border-top:1px solid rgba(255,255,255,.10);
}
.hv__foot span{font-size:11.5px;color:var(--text-inv-2)}
.hv__foot b{font-size:19px;font-weight:800;color:#fff;letter-spacing:-.02em}

.hv__side{
  right:-6px;top:0;width:236px;padding:16px;z-index:2;
  animation:floatB 11s ease-in-out infinite;
}
@keyframes floatB{0%,100%{transform:translateY(0)}50%{transform:translateY(12px)}}
.hv__side h4{font-size:11.5px;font-weight:700;color:var(--text-inv-2);letter-spacing:.1em;text-transform:uppercase}
.hv__tbl{margin-top:12px;display:grid;grid-template-columns:1fr repeat(3,26px);gap:6px 4px;align-items:center}
.hv__tbl i{font-style:normal;font-size:10px;color:var(--text-inv-2);text-align:center}
.hv__tbl b{font-size:11px;font-weight:600;color:#fff}
.hv__dot{width:100%;height:20px;border-radius:5px;background:rgba(255,255,255,.07);display:grid;place-items:center}
.hv__dot.on{background:rgba(47,107,230,.55)}
.hv__dot.half{background:rgba(232,144,44,.5)}
.hv__dot em{font-style:normal;font-size:9px;font-weight:700;color:#fff;opacity:.9}

.hv__phone{
  right:44px;bottom:-6px;width:186px;padding:12px;z-index:4;
  border-radius:26px;
  animation:floatC 8s ease-in-out infinite;
}
@keyframes floatC{0%,100%{transform:translateY(0) rotate(-1.2deg)}50%{transform:translateY(-8px) rotate(-1.2deg)}}
.hv__phone-top{display:flex;align-items:center;justify-content:space-between;padding:0 4px 10px}
.hv__phone-top span{font-size:10px;font-weight:700;color:#fff}
.hv__phone-top i{width:26px;height:4px;border-radius:3px;background:rgba(255,255,255,.22)}
.hv__phone-body{
  border-radius:16px;padding:12px;
  background:linear-gradient(165deg,rgba(47,107,230,.30),rgba(10,15,26,.55));
  border:1px solid rgba(255,255,255,.10);
}
.hv__phone-body p{font-size:10px;color:var(--text-inv-2);letter-spacing:.06em}
.hv__phone-body strong{display:block;margin-top:4px;font-size:22px;font-weight:800;color:#fff;letter-spacing:-.02em}
.hv__phone-body strong small{font-size:11px;font-weight:600;color:var(--text-inv-2);margin-left:3px}
.hv__bars{display:flex;align-items:flex-end;gap:5px;height:44px;margin-top:12px}
.hv__bars i{flex:1;border-radius:4px 4px 2px 2px;background:linear-gradient(180deg,rgba(143,178,247,.95),rgba(47,107,230,.35))}
.hv__bars i:nth-child(1){height:38%}
.hv__bars i:nth-child(2){height:62%}
.hv__bars i:nth-child(3){height:48%}
.hv__bars i:nth-child(4){height:84%}
.hv__bars i:nth-child(5){height:70%}
.hv__bars i:nth-child(6){height:100%;background:linear-gradient(180deg,#FFC98A,rgba(232,144,44,.4))}

/* ============================================================
   Marquee strip
   ============================================================ */
.strip{
  border-bottom:1px solid var(--line);
  background:var(--paper);
  overflow:hidden;
}
.strip__inner{
  display:flex;align-items:center;gap:0;
  height:64px;
}
.strip__label{
  flex:none;padding-right:26px;margin-right:26px;
  border-right:1px solid var(--line);
  font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--text-3);
}
.strip__track{display:flex;gap:44px;overflow:hidden;flex:1;-webkit-mask-image:linear-gradient(90deg,transparent,#000 6%,#000 94%,transparent);mask-image:linear-gradient(90deg,transparent,#000 6%,#000 94%,transparent)}
.strip__row{display:flex;gap:44px;flex:none;animation:slide 26s linear infinite}
@keyframes slide{from{transform:translateX(0)}to{transform:translateX(-100%)}}
.strip__row span{
  display:inline-flex;align-items:center;gap:9px;
  font-size:14px;font-weight:600;color:var(--text-2);white-space:nowrap;
}
.strip__row span::before{
  content:"";width:5px;height:5px;border-radius:50%;background:var(--brand-300);
}

/* ============================================================
   Pain
   ============================================================ */
.pain{padding:var(--sec-y) 0;background:var(--paper)}
.pain__grid{
  display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-top:56px;
}
.pain__card{
  position:relative;
  padding:30px 28px 28px;
  border-radius:var(--r-lg);
  background:var(--canvas);
  border:1px solid var(--line);
  transition:transform .35s var(--ease),box-shadow .35s var(--ease),border-color .3s ease,background-color .3s ease;
  overflow:hidden;
}
.pain__card::after{
  content:"";position:absolute;inset:auto -30% -60% auto;width:220px;height:220px;border-radius:50%;
  background:radial-gradient(closest-side,rgba(232,144,44,.16),transparent);
  opacity:0;transition:opacity .4s ease;
}
.pain__card:hover{transform:translateY(-6px);background:#fff;border-color:#DCE4F2;box-shadow:var(--sh-md)}
.pain__card:hover::after{opacity:1}
.pain__idx{
  display:inline-flex;align-items:center;justify-content:center;
  width:34px;height:34px;border-radius:10px;
  background:#fff;border:1px solid var(--line);
  font-size:13px;font-weight:800;color:var(--text-3);
  font-variant-numeric:tabular-nums;
}
.pain__card h3{margin-top:20px;font-size:19px;font-weight:750;letter-spacing:-.015em;line-height:1.4}
.pain__card p{margin-top:10px;font-size:14.5px;color:var(--text-2);line-height:1.72}
.pain__shift{
  display:flex;align-items:center;gap:10px;
  margin-top:22px;padding-top:18px;border-top:1px dashed var(--line);
  font-size:13px;font-weight:600;
}
.pain__shift s{color:var(--text-3);text-decoration-thickness:1px;text-underline-offset:3px}
.pain__shift svg{width:14px;height:14px;color:var(--brand);flex:none}
.pain__shift b{color:var(--brand-600)}

/* ============================================================
   Features (bento)
   ============================================================ */
.features{
  padding:var(--sec-y) 0;
  background:linear-gradient(180deg,var(--canvas) 0%,#FBFCFE 100%);
  border-top:1px solid var(--line);
  border-bottom:1px solid var(--line);
}
.bento{
  display:grid;
  grid-template-columns:repeat(6,1fr);
  gap:18px;
  margin-top:56px;
}
.fcard{
  position:relative;
  display:flex;flex-direction:column;
  padding:28px;
  border-radius:var(--r-lg);
  background:#fff;
  border:1px solid var(--line);
  box-shadow:var(--sh-xs);
  transition:transform .35s var(--ease),box-shadow .35s var(--ease),border-color .3s ease;
  overflow:hidden;
}
.fcard:hover{transform:translateY(-5px);box-shadow:var(--sh-md);border-color:#D8E2F5}
.fcard__ico{
  width:42px;height:42px;border-radius:12px;
  display:grid;place-items:center;flex:none;
  background:var(--brand-50);color:var(--brand-600);
  border:1px solid #DCE7FF;
}
.fcard__ico svg{width:20px;height:20px}
.fcard__ico--o{background:var(--accent-50);color:#B96C10;border-color:#FBE3C4}
.fcard h3{margin-top:18px;font-size:17.5px;font-weight:750;letter-spacing:-.012em}
.fcard p{margin-top:8px;font-size:14px;color:var(--text-2);line-height:1.7}
.fcard__tag{
  margin-top:auto;padding-top:16px;
  display:flex;flex-wrap:wrap;gap:6px;
}
.fcard__tag span{
  padding:4px 9px;border-radius:6px;
  background:var(--canvas);border:1px solid var(--line);
  font-size:11.5px;font-weight:600;color:var(--text-2);
}
.fcard--lg{grid-column:span 3;padding:32px}
.fcard--md{grid-column:span 3}
.fcard--sm{grid-column:span 2}
.fcard--dark{
  background:linear-gradient(160deg,var(--ink-2) 0%,var(--ink) 100%);
  border-color:rgba(255,255,255,.10);
  color:var(--text-inv);
}
.fcard--dark h3{color:#fff}
.fcard--dark p{color:var(--text-inv-2)}
.fcard--dark .fcard__ico{background:rgba(47,107,230,.22);border-color:rgba(143,178,247,.28);color:#BFD3FF}
.fcard--dark .fcard__tag span{background:rgba(255,255,255,.06);border-color:rgba(255,255,255,.12);color:var(--text-inv-2)}
.fcard--dark::after{
  content:"";position:absolute;right:-40px;top:-40px;width:200px;height:200px;border-radius:50%;
  background:radial-gradient(closest-side,rgba(47,107,230,.45),transparent);
  pointer-events:none;
}
/* wide banner card */
.fcard--wide{
  grid-column:span 6;
  flex-direction:row;align-items:center;gap:26px;
  padding:30px 34px;
}
.fcard--wide .fcard__ico{margin:0}
.fcard--wide .fcard__body{flex:1;min-width:0}
.fcard--wide h3{margin-top:0}
.fcard--wide p{margin-top:6px;max-width:620px}
.fcard--wide .fcard__tag{margin:0;padding:0;flex:none;justify-content:flex-end;max-width:320px}

/* mini record UI inside big card */
.mini{
  margin-top:22px;padding:16px;border-radius:var(--r);
  background:var(--canvas);border:1px solid var(--line);
}
.mini__row{display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px dashed var(--line)}
.mini__row:last-child{border-bottom:0;padding-bottom:0}
.mini__row:first-child{padding-top:0}
.mini__av{width:26px;height:26px;border-radius:8px;background:var(--brand-50);color:var(--brand-600);display:grid;place-items:center;font-size:11px;font-weight:750;flex:none}
.mini__av--o{background:var(--accent-50);color:#B96C10}
.mini__t{flex:1;min-width:0;font-size:12.5px;font-weight:600;color:var(--text)}
.mini__t small{display:block;font-size:11px;font-weight:500;color:var(--text-3);margin-top:1px}
.mini__v{font-size:12.5px;font-weight:750;color:var(--text);font-variant-numeric:tabular-nums}
.mini__v--o{color:#B96C10}

/* ============================================================
   Dual (dark)
   ============================================================ */
.dual{
  position:relative;
  padding:var(--sec-y) 0;
  background:
    radial-gradient(900px 500px at 88% 0%,rgba(47,107,230,.30),transparent 62%),
    radial-gradient(700px 420px at 0% 100%,rgba(232,144,44,.14),transparent 62%),
    var(--ink);
  color:var(--text-inv);
  overflow:hidden;
}
.dual::before{
  content:"";position:absolute;inset:0;
  background-image:
    linear-gradient(rgba(255,255,255,.04) 1px,transparent 1px),
    linear-gradient(90deg,rgba(255,255,255,.04) 1px,transparent 1px);
  background-size:58px 58px;
  -webkit-mask-image:radial-gradient(100% 80% at 50% 50%,#000 10%,transparent 80%);
  mask-image:radial-gradient(100% 80% at 50% 50%,#000 10%,transparent 80%);
  pointer-events:none;
}
.dual__grid{
  position:relative;
  display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.05fr);
  gap:64px;align-items:center;
}
.dual h2{
  margin-top:18px;
  font-size:clamp(28px,3.4vw,44px);line-height:1.16;letter-spacing:-.025em;font-weight:800;
}
.dual__lead{margin-top:18px;font-size:16px;line-height:1.78;color:var(--text-inv-2);max-width:460px}
.dual__list{margin-top:32px;display:grid;gap:2px}
.dual__item{
  display:flex;gap:14px;padding:16px 0;
  border-bottom:1px solid rgba(255,255,255,.08);
}
.dual__item:last-child{border-bottom:0}
.dual__item svg{width:19px;height:19px;color:var(--brand-300);flex:none;margin-top:3px}
.dual__item b{display:block;font-size:15px;font-weight:700;color:#fff}
.dual__item span{display:block;margin-top:3px;font-size:13.5px;color:var(--text-inv-2);line-height:1.65}

.dual__visual{position:relative;height:440px}
.dv__browser{
  position:absolute;inset:0 0 60px 0;
  border-radius:var(--r-lg);
  background:rgba(255,255,255,.05);
  border:1px solid rgba(255,255,255,.13);
  backdrop-filter:blur(20px);
  box-shadow:0 40px 80px -30px rgba(0,0,0,.8);
  overflow:hidden;
}
.dv__bar{
  display:flex;align-items:center;gap:6px;
  height:38px;padding:0 14px;
  border-bottom:1px solid rgba(255,255,255,.09);
  background:rgba(255,255,255,.03);
}
.dv__bar i{width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,.18)}
.dv__bar span{
  margin-left:10px;font-size:10.5px;color:var(--text-inv-2);
  padding:3px 10px;border-radius:6px;background:rgba(255,255,255,.06);
}
.dv__body{padding:18px}
.dv__kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
.dv__kpi{
  padding:12px;border-radius:12px;
  background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.09);
}
.dv__kpi p{font-size:10px;color:var(--text-inv-2);letter-spacing:.06em}
.dv__kpi b{display:block;margin-top:5px;font-size:17px;font-weight:800;color:#fff;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
.dv__kpi b small{font-size:10px;font-weight:600;color:var(--text-inv-2);margin-left:2px}
.dv__chart{
  margin-top:12px;padding:14px;border-radius:12px;
  background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);
}
.dv__chart p{font-size:10px;color:var(--text-inv-2);letter-spacing:.06em}
.dv__cols{display:flex;align-items:flex-end;gap:7px;height:78px;margin-top:12px}
.dv__cols i{flex:1;border-radius:4px 4px 2px 2px;background:linear-gradient(180deg,rgba(143,178,247,.9),rgba(47,107,230,.28))}
.dv__cols i:nth-child(1){height:44%}
.dv__cols i:nth-child(2){height:66%}
.dv__cols i:nth-child(3){height:52%}
.dv__cols i:nth-child(4){height:80%}
.dv__cols i:nth-child(5){height:60%}
.dv__cols i:nth-child(6){height:92%}
.dv__cols i:nth-child(7){height:72%}
.dv__cols i:nth-child(8){height:100%;background:linear-gradient(180deg,#FFC98A,rgba(232,144,44,.35))}

.dv__phone{
  position:absolute;right:6px;bottom:0;width:172px;
  padding:10px;border-radius:24px;
  background:rgba(17,24,39,.92);
  border:1px solid rgba(255,255,255,.16);
  backdrop-filter:blur(20px);
  box-shadow:0 30px 60px -20px rgba(0,0,0,.85);
  animation:floatC 9s ease-in-out infinite;
}
.dv__phone .ph-top{display:flex;justify-content:space-between;align-items:center;padding:2px 4px 9px}
.dv__phone .ph-top span{font-size:9.5px;font-weight:700;color:#fff}
.dv__phone .ph-top i{width:22px;height:3px;border-radius:2px;background:rgba(255,255,255,.24)}
.dv__phone .ph-body{
  border-radius:15px;padding:11px;
  background:linear-gradient(165deg,rgba(47,107,230,.34),rgba(10,15,26,.6));
  border:1px solid rgba(255,255,255,.10);
}
.dv__phone .ph-body p{font-size:9px;color:var(--text-inv-2);letter-spacing:.06em}
.dv__phone .ph-body b{display:block;margin-top:3px;font-size:19px;font-weight:800;color:#fff;letter-spacing:-.02em}
.dv__phone .ph-body b small{font-size:9.5px;font-weight:600;color:var(--text-inv-2);margin-left:2px}
.dv__phone .ph-line{display:flex;align-items:center;gap:6px;margin-top:9px;padding-top:9px;border-top:1px solid rgba(255,255,255,.10)}
.dv__phone .ph-line i{width:5px;height:5px;border-radius:50%;background:#4ADE80}
.dv__phone .ph-line span{font-size:9px;color:#86EFAC;font-weight:600}

/* ============================================================
   Steps
   ============================================================ */
.steps{padding:var(--sec-y) 0;background:var(--paper)}
.steps__grid{
  display:grid;grid-template-columns:repeat(4,1fr);gap:18px;
  margin-top:56px;position:relative;
}
.step{
  position:relative;
  padding:26px 24px 28px;
  border-radius:var(--r-lg);
  background:#fff;
  border:1px solid var(--line);
  box-shadow:var(--sh-xs);
  transition:transform .35s var(--ease),box-shadow .35s var(--ease),border-color .3s ease;
}
.step:hover{transform:translateY(-6px);box-shadow:var(--sh-md);border-color:#D8E2F5}
.step__head{display:flex;align-items:center;justify-content:space-between;gap:12px}
.step__dot{
  font-size:12.5px;font-weight:800;letter-spacing:.1em;color:var(--brand);
  font-variant-numeric:tabular-nums;
}
.step__ico{
  width:38px;height:38px;border-radius:11px;flex:none;
  display:grid;place-items:center;
  background:var(--brand-50);color:var(--brand-600);
  border:1px solid #DCE7FF;
}
.step__ico svg{width:18px;height:18px}
.step h3{margin-top:22px;font-size:16.5px;font-weight:750;letter-spacing:-.01em}
.step p{margin-top:8px;font-size:13.8px;color:var(--text-2);line-height:1.7}
.step:not(:last-child)::after{
  content:"";position:absolute;right:-12px;top:50%;z-index:2;
  width:7px;height:7px;margin-top:-3.5px;
  border-top:1.6px solid var(--brand-100);
  border-right:1.6px solid var(--brand-100);
  transform:rotate(45deg);
}

/* ============================================================
   Stats
   ============================================================ */
.stats{
  padding:0 0 var(--sec-y);
  background:var(--paper);
}
.stats__box{
  display:grid;grid-template-columns:repeat(4,1fr);
  border-radius:var(--r-xl);
  background:linear-gradient(150deg,#F2F6FF 0%,#FBFCFE 55%,#FFF8EE 100%);
  border:1px solid var(--line);
  overflow:hidden;
}
.stat{
  padding:38px 30px;
  border-right:1px solid var(--line);
}
.stat:last-child{border-right:0}
.stat b{
  display:block;
  font-size:clamp(30px,3.2vw,42px);
  font-weight:800;letter-spacing:-.035em;line-height:1;
  color:var(--text);
  font-variant-numeric:tabular-nums;
}
.stat b em{font-style:normal;font-size:.5em;font-weight:700;color:var(--brand);margin-left:3px;letter-spacing:0}
.stat span{display:block;margin-top:12px;font-size:13.5px;font-weight:600;color:var(--text-2)}

/* ============================================================
   CTA
   ============================================================ */
.cta{padding:0 0 var(--sec-y);background:var(--paper)}
.cta__box{
  position:relative;
  padding:clamp(44px,6vw,76px) clamp(28px,5vw,64px);
  border-radius:var(--r-xl);
  background:
    radial-gradient(700px 400px at 88% 0%,rgba(232,144,44,.28),transparent 60%),
    radial-gradient(800px 460px at 10% 110%,rgba(47,107,230,.55),transparent 62%),
    var(--ink);
  color:var(--text-inv);
  overflow:hidden;
  text-align:center;
}
.cta__box::before{
  content:"";position:absolute;inset:0;
  background-image:
    linear-gradient(rgba(255,255,255,.05) 1px,transparent 1px),
    linear-gradient(90deg,rgba(255,255,255,.05) 1px,transparent 1px);
  background-size:52px 52px;
  -webkit-mask-image:radial-gradient(90% 90% at 50% 50%,#000 10%,transparent 78%);
  mask-image:radial-gradient(90% 90% at 50% 50%,#000 10%,transparent 78%);
  pointer-events:none;
}
.cta__box h2{
  position:relative;
  font-size:clamp(28px,3.8vw,46px);line-height:1.14;letter-spacing:-.03em;font-weight:800;
}
.cta__chip{
  position:absolute;z-index:2;
  display:inline-flex;align-items:center;gap:8px;
  padding:10px 15px;border-radius:12px;
  background:rgba(255,255,255,.07);
  border:1px solid rgba(255,255,255,.15);
  backdrop-filter:blur(12px);
  font-size:12.5px;font-weight:600;color:var(--text-inv-2);
  box-shadow:0 18px 36px -18px rgba(0,0,0,.7);
}
.cta__chip i{width:6px;height:6px;border-radius:50%;background:#4ADE80;flex:none}
.cta__chip--l{left:clamp(18px,4vw,52px);top:clamp(22px,4vw,46px);transform:rotate(-3deg)}
.cta__chip--r{right:clamp(18px,4vw,52px);bottom:clamp(22px,4vw,46px);transform:rotate(2.5deg)}
.cta__chip--r svg{width:14px;height:14px;color:var(--brand-300);flex:none}
.cta__box p{
  position:relative;
  margin:18px auto 0;max-width:520px;
  font-size:16px;line-height:1.75;color:var(--text-inv-2);
}
.cta__btns{
  position:relative;
  display:flex;flex-wrap:wrap;gap:12px;justify-content:center;margin-top:34px;
}
.cta__note{
  position:relative;
  margin-top:22px;font-size:12.5px;color:var(--text-inv-2);
  display:flex;flex-wrap:wrap;gap:8px 20px;justify-content:center;
}
.cta__note span{display:inline-flex;align-items:center;gap:6px}
.cta__note svg{width:13px;height:13px;color:var(--brand-300)}

/* ============================================================
   Footer
   ============================================================ */
.ftr{
  background:var(--ink);
  color:var(--text-inv-2);
  padding:72px 0 34px;
  border-top:1px solid rgba(255,255,255,.07);
}
.ftr__top{
  display:grid;grid-template-columns:minmax(0,1.4fr) repeat(3,minmax(0,.7fr));
  gap:48px;
}
.ftr__brand p{margin-top:18px;font-size:13.8px;line-height:1.75;max-width:300px}
.ftr__slogan{
  margin-top:16px;font-size:14px;font-weight:650;color:#fff;
}
.ftr h4{font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#fff;opacity:.85}
.ftr ul{margin-top:16px;display:grid;gap:11px}
.ftr ul a{font-size:13.8px;color:var(--text-inv-2);transition:color .2s ease}
.ftr ul a:hover{color:#fff}
.ftr__bottom{
  display:flex;flex-wrap:wrap;gap:12px 24px;align-items:center;justify-content:space-between;
  margin-top:56px;padding-top:26px;
  border-top:1px solid rgba(255,255,255,.08);
  font-size:12.5px;color:#7C8AA3;
}
.ftr__bottom div{display:flex;flex-wrap:wrap;gap:18px}

/* ============================================================
   Responsive
   ============================================================ */
@media (max-width:1080px){
  :root{--sec-y:96px}
  .hero__grid{grid-template-columns:1fr;gap:64px}
  .hero__lead{max-width:none}
  .hv{height:480px;max-width:560px}
  .dual__grid{grid-template-columns:1fr;gap:52px}
  .dual__visual{height:400px;max-width:560px}
  .bento{grid-template-columns:repeat(4,1fr)}
  .fcard--lg,.fcard--md{grid-column:span 2}
  .fcard--sm{grid-column:span 2}
  .fcard--wide{grid-column:span 4}
  .steps__grid{grid-template-columns:repeat(2,1fr);gap:18px}
  .step:not(:last-child)::after{display:none}
  .stats__box{grid-template-columns:repeat(2,1fr)}
  .stat:nth-child(2){border-right:0}
  .stat:nth-child(1),.stat:nth-child(2){border-bottom:1px solid var(--line)}
  .ftr__top{grid-template-columns:1fr 1fr;gap:40px}
}
@media (max-width:860px){
  .cta__chip{display:none}
  .nav,.hdr__login{display:none}
  .burger{display:flex}
  .hdr__actions .btn{display:none}
  .pain__grid{grid-template-columns:1fr}
  .hv__side{display:none}
  .hv__phone{right:0}
}
@media (max-width:640px){
  :root{--sec-y:72px;--gutter:20px}
  .hero{padding:calc(72px + 56px) 0 72px}
  .hero__cta .btn{width:100%}
  .hero__trust{gap:10px 16px}
  .hv{height:430px}
  .hv__main{width:100%;padding:16px}
  .hv__phone{width:150px;right:-4px;bottom:-10px}
  .bento{grid-template-columns:1fr;gap:14px}
  .fcard--lg,.fcard--md,.fcard--sm,.fcard--wide{grid-column:span 1}
  .fcard{padding:24px}
  .fcard--wide{flex-direction:column;align-items:flex-start;gap:16px;padding:24px}
  .fcard--wide .fcard__tag{justify-content:flex-start;max-width:none}
  .steps__grid{grid-template-columns:1fr;gap:14px}
  .step{padding:22px 20px 24px}
  .stats__box{grid-template-columns:1fr}
  .stat{border-right:0;border-bottom:1px solid var(--line);padding:28px 24px}
  .stat:last-child{border-bottom:0}
  .ftr__top{grid-template-columns:1fr;gap:36px}
  .cta__btns .btn{width:100%}
  .strip__label{display:none}
  .dual__visual{height:360px}
  .dv__phone{width:140px;right:0}
  .dv__kpis{grid-template-columns:repeat(2,1fr)}
  .dv__kpis .dv__kpi:last-child{display:none}
}
@media (prefers-reduced-motion:reduce){
  *,*::before,*::after{animation-duration:.001ms !important;animation-iteration-count:1 !important;transition-duration:.001ms !important;scroll-behavior:auto !important}
  .reveal{opacity:1;transform:none}
}
</style>
<link rel="stylesheet" href="css/landing-auth.css?v=6">
</head>
<body>

<!-- ================= Header ================= -->
<header class="hdr" id="hdr">
  <div class="wrap hdr__inner">
    <a class="brand" href="#top" aria-label="记工 首页">
      <span class="brand__mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.1" stroke-linecap="round">
          <path d="M4 6h16M4 18h16M12 6v12"/>
        </svg>
      </span>
      <span class="brand__txt">
        <span class="brand__name">记工</span>
        <span class="brand__sub">工地记工 · 考勤 · 结算</span>
      </span>
    </a>

    <nav class="nav" aria-label="主导航">
      <a href="#pain">为什么用</a>
      <a href="#features">功能</a>
      <a href="#dual">双端同步</a>
      <a href="#steps">怎么用</a>
    </nav>

    <div class="hdr__actions">
      <a class="hdr__login" href="javascript:;" data-auth="login">登录</a>
      <a class="btn btn--primary btn--sm" href="javascript:;" data-auth="register">免费注册</a>
      <button class="burger" id="burger" aria-label="打开菜单" aria-expanded="false" aria-controls="mnav">
        <span></span>
      </button>
    </div>
  </div>
</header>

<div class="mnav" id="mnav">
  <a href="#pain">为什么用</a>
  <a href="#features">功能</a>
  <a href="#dual">双端同步</a>
  <a href="#steps">怎么用</a>
  <a href="javascript:;" data-auth="login">登录</a>
  <a class="btn btn--primary" href="javascript:;" data-auth="register">免费注册</a>
</div>

<!-- ================= Hero ================= -->
<section class="hero" id="top">
  <div class="wrap hero__grid">
    <div class="hero__copy">
      <div class="hero__badge reveal">
        <b><i></i>网页 + App</b>
        数据实时同步 · 安全无广告
      </div>

      <h1 class="reveal" data-d="1">工地记工，<br><em>一笔就清。</em></h1>

      <p class="hero__lead reveal" data-d="2">
        记工、考勤、付款、对账<strong>一套搞定</strong>。施工一线随手记，工钱账目随时查，班组管理清清楚楚。
      </p>

      <div class="hero__cta reveal" data-d="3">
        <a class="btn btn--primary" href="javascript:;" data-auth="register">
          免费注册使用
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
        <a class="btn btn--ghost" href="download.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M7 11l5 5 5-5M5 21h14"/></svg>
          下载 Android App
        </a>
      </div>

      <ul class="hero__trust reveal" data-d="4">
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>网页 + App 双端</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>数据实时同步</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>考勤一键导出</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>免费使用</li>
      </ul>
    </div>

    <!-- Product UI mock -->
    <div class="hv reveal" data-d="2" aria-hidden="true">
      <div class="hv__glow"></div>

      <div class="hv__card hv__main">
        <div class="hv__head">
          <div>
            <div class="hv__title">今日记工</div>
            <div class="hv__date num">10 月 21 日 · 周二</div>
          </div>
          <span class="hv__live"><i></i>已同步</span>
        </div>

        <div class="hv__row">
          <span class="hv__av">张</span>
          <div class="hv__who">
            <div class="hv__name">张三</div>
            <div class="hv__meta">点工 · 上午 + 下午</div>
          </div>
          <div class="hv__amt num">¥480<small>1.5 工</small></div>
        </div>

        <div class="hv__row">
          <span class="hv__av hv__av--o">李</span>
          <div class="hv__who">
            <div class="hv__name">李四</div>
            <div class="hv__meta">计件 · 12 件</div>
          </div>
          <div class="hv__amt num">¥360<small>12 件</small></div>
        </div>

        <div class="hv__row">
          <span class="hv__av hv__av--g">王</span>
          <div class="hv__who">
            <div class="hv__name">王五</div>
            <div class="hv__meta">加班 · 2 小时</div>
          </div>
          <div class="hv__amt num">¥120<small>2 h</small></div>
        </div>

        <div class="hv__foot">
          <span>今日合计</span>
          <b class="num">¥960</b>
        </div>
      </div>

      <div class="hv__card hv__side">
        <h4>考勤表</h4>
        <div class="hv__tbl">
          <i></i><i>一</i><i>二</i><i>三</i>
          <b>张三</b>
          <span class="hv__dot on"><em>1</em></span>
          <span class="hv__dot on"><em>1</em></span>
          <span class="hv__dot half"><em>½</em></span>
          <b>李四</b>
          <span class="hv__dot on"><em>1</em></span>
          <span class="hv__dot"><em></em></span>
          <span class="hv__dot on"><em>1</em></span>
          <b>王五</b>
          <span class="hv__dot half"><em>½</em></span>
          <span class="hv__dot on"><em>1</em></span>
          <span class="hv__dot on"><em>1</em></span>
        </div>
      </div>

      <div class="hv__card hv__phone">
        <div class="hv__phone-top">
          <span>本月工钱</span>
          <i></i>
        </div>
        <div class="hv__phone-body">
          <p>应发合计</p>
          <strong class="num">28,640<small>元</small></strong>
          <div class="hv__bars">
            <i></i><i></i><i></i><i></i><i></i><i></i>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= Strip ================= -->
<div class="strip">
  <div class="wrap strip__inner">
    <span class="strip__label">一套搞定</span>
    <div class="strip__track">
      <div class="strip__row">
        <span>点工 / 计件 / 加班</span>
        <span>流水与日历</span>
        <span>考勤表导出 Excel</span>
        <span>付款与对账</span>
        <span>成员与工种</span>
        <span>工资设置</span>
        <span>共享协作</span>
        <span>报名链接</span>
      </div>
      <div class="strip__row" aria-hidden="true">
        <span>点工 / 计件 / 加班</span>
        <span>流水与日历</span>
        <span>考勤表导出 Excel</span>
        <span>付款与对账</span>
        <span>成员与工种</span>
        <span>工资设置</span>
        <span>共享协作</span>
        <span>报名链接</span>
      </div>
    </div>
  </div>
</div>

<!-- ================= Pain ================= -->
<section class="pain" id="pain">
  <div class="wrap">
    <div class="sec-head reveal">
      <span class="eyebrow">为什么用记工</span>
      <h2>纸质账本，正在悄悄吃掉你的利润</h2>
      <p>工地上的账，最怕的不是记不住，而是记了却说不清。三件事，几乎每个班组长都踩过。</p>
    </div>

    <div class="pain__grid">
      <article class="pain__card reveal" data-d="1">
        <span class="pain__idx num">01</span>
        <h3>纸质记账，易漏易错</h3>
        <p>本子泡水、笔迹模糊、临时加人没补记。月底翻账本，一笔一笔对不上，只能自己认亏。</p>
        <div class="pain__shift">
          <s>翻本子找记录</s>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          <b>现场随手记一笔</b>
        </div>
      </article>

      <article class="pain__card reveal" data-d="2">
        <span class="pain__idx num">02</span>
        <h3>工钱说不清，对账扯皮</h3>
        <p>谁哪天出工、干了半天还是一天、付了多少还差多少，全凭记忆。工友一问，场面就僵。</p>
        <div class="pain__shift">
          <s>凭记忆解释</s>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          <b>逐人逐日有据可查</b>
        </div>
      </article>

      <article class="pain__card reveal" data-d="3">
        <span class="pain__idx num">03</span>
        <h3>人多活杂，管不过来</h3>
        <p>几个项目同时开工，几十号人不同工种不同日薪。算工天、算金额、算剩余，全靠手算。</p>
        <div class="pain__shift">
          <s>手算到深夜</s>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          <b>系统自动汇总</b>
        </div>
      </article>
    </div>
  </div>
</section>

<!-- ================= Features ================= -->
<section class="features" id="features">
  <div class="wrap">
    <div class="sec-head sec-head--center reveal">
      <span class="eyebrow">核心功能</span>
      <h2>从记一笔，到结清账</h2>
      <p>八个模块覆盖班组记工全流程，不用装一堆表格，也不用学复杂系统。</p>
    </div>

    <div class="bento">
      <!-- 1 记一笔 -->
      <article class="fcard fcard--lg reveal" data-d="1">
        <span class="fcard__ico">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        </span>
        <h3>记一笔</h3>
        <p>点工、计件、加班、备注与现场图片，出勤按上午 / 下午灵活选。三秒记完一个人，现场就能录。</p>
        <div class="mini">
          <div class="mini__row">
            <span class="mini__av">张</span>
            <div class="mini__t">张三<small>点工 · 上午 + 下午</small></div>
            <span class="mini__v num">¥480</span>
          </div>
          <div class="mini__row">
            <span class="mini__av mini__av--o">李</span>
            <div class="mini__t">李四<small>计件 · 12 件</small></div>
            <span class="mini__v mini__v--o num">¥360</span>
          </div>
        </div>
        <div class="fcard__tag"><span>点工</span><span>计件</span><span>加班</span><span>现场图片</span></div>
      </article>

      <!-- 2 流水与日历 -->
      <article class="fcard fcard--lg reveal" data-d="2">
        <span class="fcard__ico">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 11h18"/></svg>
        </span>
        <h3>流水与日历</h3>
        <p>按时间查看每日记录与详情，成员、项目两层筛选，汇总金额实时更新。翻账像翻日历一样直观。</p>
        <div class="fcard__tag"><span>日历视图</span><span>成员筛选</span><span>项目筛选</span><span>实时汇总</span></div>
      </article>

      <!-- 3 考勤表 -->
      <article class="fcard fcard--md reveal" data-d="3">
        <span class="fcard__ico">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="17" rx="3"/><path d="M3 10h18M9 10v11M15 10v11"/></svg>
        </span>
        <h3>考勤表</h3>
        <p>任意日期区间，逐人逐日展示出工与付款，一键导出 Excel / PDF，直接发给甲方或工友。</p>
        <div class="fcard__tag"><span>逐人逐日</span><span>Excel 导出</span><span>PDF 导出</span></div>
      </article>

      <!-- 4 付款与对账 -->
      <article class="fcard fcard--md reveal" data-d="4">
        <span class="fcard__ico fcard__ico--o">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h18v12H3z"/><path d="M3 11h18M7 15h4"/></svg>
        </span>
        <h3>付款与对账</h3>
        <p>按项目统计工天、金额、已付与剩余；成员逐笔明细，支持部分付款，欠多少一眼看清。</p>
        <div class="fcard__tag"><span>项目统计</span><span>部分付款</span><span>剩余金额</span></div>
      </article>

      <!-- 5 成员管理 -->
      <article class="fcard fcard--sm reveal" data-d="1">
        <span class="fcard__ico">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.4"/><path d="M2.5 20a6.5 6.5 0 0113 0M17 11.5a3 3 0 100-6M18 20a5.6 5.6 0 00-2-4.3"/></svg>
        </span>
        <h3>成员管理</h3>
        <p>资料、工种、工资、头像与证件照集中管理，成员按项目归属。</p>
      </article>

      <!-- 6 工资设置 -->
      <article class="fcard fcard--sm reveal" data-d="2">
        <span class="fcard__ico">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h10M4 18h7"/><circle cx="18" cy="16" r="3.2"/></svg>
        </span>
        <h3>工资设置</h3>
        <p>按工种设日薪与工时，记工时自动算金额，不用再按计算器。</p>
      </article>

      <!-- 7 共享协作 -->
      <article class="fcard fcard--sm reveal" data-d="3">
        <span class="fcard__ico">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/></svg>
        </span>
        <h3>共享协作</h3>
        <p>邀请搭档代班记工，记录先进「待确认」，确认后计入流水与结算。</p>
      </article>

      <!-- 8 报名链接 -->
      <article class="fcard fcard--wide fcard--dark reveal" data-d="4">
        <span class="fcard__ico">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 007 0l2-2a5 5 0 00-7-7l-1 1"/><path d="M14 11a5 5 0 00-7 0l-2 2a5 5 0 007 7l1-1"/></svg>
        </span>
        <div class="fcard__body">
          <h3>报名链接</h3>
          <p>按项目生成填写地址，工友免登录填资料，班组长确认后自动成为正式成员。招人不用再挨个加微信收信息。</p>
        </div>
        <div class="fcard__tag"><span>免登录填写</span><span>按项目生成</span><span>确认入组</span></div>
      </article>
    </div>
  </div>
</section>

<!-- ================= Dual ================= -->
<section class="dual" id="dual">
  <div class="wrap dual__grid">
    <div>
      <span class="eyebrow eyebrow--inv reveal">双端同步</span>
      <h2 class="reveal" data-d="1">网页上算账，手机上记工</h2>
      <p class="dual__lead reveal" data-d="2">
        网页端与 Android App 共用同一套账号与数据库。工地上用手机记，回到办公室用电脑对账，数据实时同步，不用来回导。
      </p>

      <div class="dual__list">
        <div class="dual__item reveal" data-d="3">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
          <div>
            <b>同一账号，两端通用</b>
            <span>网页 + Android App 共用账号与数据库，换设备不用重新录。</span>
          </div>
        </div>
        <div class="dual__item reveal" data-d="4">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
          <div>
            <b>考勤表一键导出</b>
            <span>Excel / PDF 两种格式，结算、报量、存档都能直接用。</span>
          </div>
        </div>
        <div class="dual__item reveal" data-d="5">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
          <div>
            <b>App 支持设备指纹解锁</b>
            <span>手机丢了账也不丢。需 Android 6.0 及以上，首次登录填写服务器地址。</span>
          </div>
        </div>
      </div>
    </div>

    <div class="dual__visual reveal" data-d="2" aria-hidden="true">
      <div class="dv__browser">
        <div class="dv__bar">
          <i></i><i></i><i></i>
          <span>记工 · 项目对账</span>
        </div>
        <div class="dv__body">
          <div class="dv__kpis">
            <div class="dv__kpi">
              <p>总工天</p>
              <b class="num">386<small>工</small></b>
            </div>
            <div class="dv__kpi">
              <p>应发金额</p>
              <b class="num">96,420<small>元</small></b>
            </div>
            <div class="dv__kpi">
              <p>剩余未付</p>
              <b class="num">12,800<small>元</small></b>
            </div>
          </div>
          <div class="dv__chart">
            <p>近 8 周出工趋势</p>
            <div class="dv__cols">
              <i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i>
            </div>
          </div>
        </div>
      </div>

      <div class="dv__phone">
        <div class="ph-top">
          <span>记工 App</span>
          <i></i>
        </div>
        <div class="ph-body">
          <p>今日已记</p>
          <b class="num">18<small>人</small></b>
          <div class="ph-line"><i></i><span>已同步到网页端</span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= Steps ================= -->
<section class="steps" id="steps">
  <div class="wrap">
    <div class="sec-head reveal">
      <span class="eyebrow">怎么用</span>
      <h2>四步上手，当天就能用起来</h2>
      <p>不需要培训，不需要导入历史数据。注册完，今天收工前就能记上第一笔。</p>
    </div>

    <div class="steps__grid">
      <div class="step reveal" data-d="1">
        <div class="step__head">
          <span class="step__dot num">STEP 01</span>
          <span class="step__ico">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path d="M10 17l5-5-5-5M15 12H3"/></svg>
          </span>
        </div>
        <h3>注册登录</h3>
        <p>手机号注册，网页或 App 任选一端开始。</p>
      </div>
      <div class="step reveal" data-d="2">
        <div class="step__head">
          <span class="step__dot num">STEP 02</span>
          <span class="step__ico">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h18v13H3z"/><path d="M8 7V4h8v3M12 11v5M9.5 13.5h5"/></svg>
          </span>
        </div>
        <h3>建项目、加成员</h3>
        <p>建好项目，录入工种与日薪，或发报名链接让工友自己填。</p>
      </div>
      <div class="step reveal" data-d="3">
        <div class="step__head">
          <span class="step__dot num">STEP 03</span>
          <span class="step__ico">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/></svg>
          </span>
        </div>
        <h3>每天记一笔</h3>
        <p>收工前花三分钟，把当天出工和加班记清楚。</p>
      </div>
      <div class="step reveal" data-d="4">
        <div class="step__head">
          <span class="step__dot num">STEP 04</span>
          <span class="step__ico">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><path d="M7 10l5 5 5-5M12 15V3"/></svg>
          </span>
        </div>
        <h3>对账、付款、导出</h3>
        <p>按项目看工天与金额，付款后导出考勤表存档。</p>
      </div>
    </div>
  </div>
</section>

<!-- ================= Stats ================= -->
<section class="stats">
  <div class="wrap">
    <div class="stats__box reveal">
      <div class="stat">
        <b class="num" data-count="8">0</b>
        <span>项核心功能，覆盖记工全流程</span>
      </div>
      <div class="stat">
        <b class="num" data-count="2">0</b>
        <span>端同步：网页 + Android App</span>
      </div>
      <div class="stat">
        <b class="num" data-count="1">0</b>
        <span>键导出考勤表 Excel / PDF</span>
      </div>
      <div class="stat">
        <b class="num" data-count="0">0</b>
        <span>元起用，免费注册、安全无广告</span>
      </div>
    </div>
  </div>
</section>

<!-- ================= CTA ================= -->
<section class="cta" id="register">
  <div class="wrap">
    <div class="cta__box reveal">
      <div class="cta__chip cta__chip--l" aria-hidden="true"><i></i>今日已记 18 人</div>
      <div class="cta__chip cta__chip--r" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><path d="M7 10l5 5 5-5M12 15V3"/></svg>
        考勤表已导出 · Excel
      </div>
      <h2>今天开始，把工钱记清楚</h2>
      <p>每天记一笔，工钱不再糊涂。免费注册，网页和 App 都能用。</p>
      <div class="cta__btns">
        <a class="btn btn--primary" href="javascript:;" data-auth="register">
          免费注册使用
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
        <a class="btn btn--ghost" href="download.php" id="download">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M7 11l5 5 5-5M5 21h14"/></svg>
          下载 Android App
        </a>
      </div>
      <div class="cta__note">
        <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>免费使用</span>
        <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>安全无广告</span>
        <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>数据实时同步</span>
      </div>
    </div>
  </div>
</section>

<!-- ================= Footer ================= -->
<footer class="ftr">
  <div class="wrap">
    <div class="ftr__top">
      <div class="ftr__brand">
        <a class="brand" href="#top" aria-label="记工 首页">
          <span class="brand__mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.1" stroke-linecap="round">
              <path d="M4 6h16M4 18h16M12 6v12"/>
            </svg>
          </span>
          <span class="brand__txt">
            <span class="brand__name">记工</span>
            <span class="brand__sub">工地记工 · 考勤 · 结算</span>
          </span>
        </a>
        <p class="ftr__slogan">每天记一笔，工钱不再糊涂</p>
        <p>给工地班组长的一体化记工工作台。记工、考勤、付款、对账一套搞定。</p>
      </div>

      <div>
        <h4>产品</h4>
        <ul>
          <li><a href="#features">功能</a></li>
          <li><a href="#dual">双端同步</a></li>
          <li><a href="#steps">使用流程</a></li>
          <li><a href="download.php">下载 App</a></li>
        </ul>
      </div>

      <div>
        <h4>开始使用</h4>
        <ul>
          <li><a href="javascript:;" data-auth="register">免费注册</a></li>
          <li><a href="javascript:;" data-auth="login">登录</a></li>
          <li><a href="#features">报名链接</a></li>
          <li><a href="#features">考勤表导出</a></li>
        </ul>
      </div>

      <div>
        <h4>支持</h4>
        <ul>
          <li><a href="#steps">新手引导</a></li>
          <li><a href="#dual">App 安装说明</a></li>
          <li><a href="#pain">常见问题</a></li>
        </ul>
      </div>
    </div>

    <div class="ftr__bottom">
      <span>© <span class="num">2026</span> 记工 · 工地记工管理平台</span>
      <div>
        <span>网页 + Android App</span>
        <span>安全无广告</span>
      </div>
    </div>
  </div>
</footer>

<script>
(function () {
  'use strict';

  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Header solid on scroll ---------- */
  var hdr = document.getElementById('hdr');
  function onScroll() {
    if (window.scrollY > 12) hdr.classList.add('is-solid');
    else hdr.classList.remove('is-solid');
  }
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ---------- Mobile nav ---------- */
  var burger = document.getElementById('burger');
  var mnav = document.getElementById('mnav');
  function closeNav() {
    burger.classList.remove('is-open');
    mnav.classList.remove('is-open');
    burger.setAttribute('aria-expanded', 'false');
    burger.setAttribute('aria-label', '打开菜单');
  }
  burger.addEventListener('click', function () {
    var open = mnav.classList.toggle('is-open');
    burger.classList.toggle('is-open', open);
    burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    burger.setAttribute('aria-label', open ? '关闭菜单' : '打开菜单');
  });
  mnav.querySelectorAll('a').forEach(function (a) {
    a.addEventListener('click', closeNav);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeNav();
  });

  /* ---------- Reveal on scroll ---------- */
  var revealEls = document.querySelectorAll('.reveal');
  if (reduce || !('IntersectionObserver' in window)) {
    revealEls.forEach(function (el) { el.classList.add('is-in'); });
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          en.target.classList.add('is-in');
          io.unobserve(en.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
    revealEls.forEach(function (el) { io.observe(el); });
  }

  /* ---------- Count up ---------- */
  var counters = document.querySelectorAll('[data-count]');
  function runCount(el) {
    var target = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (reduce || target === 0) { el.textContent = String(target); return; }
    var start = null, dur = 1100;
    function tick(ts) {
      if (start === null) start = ts;
      var p = Math.min((ts - start) / dur, 1);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = String(Math.round(target * eased));
      if (p < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }
  if ('IntersectionObserver' in window) {
    var cio = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { runCount(en.target); cio.unobserve(en.target); }
      });
    }, { threshold: 0.6 });
    counters.forEach(function (el) { cio.observe(el); });
  } else {
    counters.forEach(runCount);
  }

  /* ---------- Nav active state ---------- */
  var navLinks = Array.prototype.slice.call(document.querySelectorAll('.nav a'));
  var sections = navLinks.map(function (a) {
    return document.querySelector(a.getAttribute('href'));
  }).filter(Boolean);

  if ('IntersectionObserver' in window && sections.length) {
    var sio = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        navLinks.forEach(function (a) {
          a.classList.toggle('is-active', a.getAttribute('href') === '#' + en.target.id);
        });
      });
    }, { rootMargin: '-45% 0px -50% 0px', threshold: 0 });
    sections.forEach(function (s) { sio.observe(s); });
  }
})();
</script>

<!-- ================= 登录弹窗 ================= -->
<div class="auth-modal" id="loginModal" role="dialog" aria-modal="true" aria-labelledby="loginTitle">
  <div class="auth-dialog">
    <button type="button" class="auth-close" data-close aria-label="关闭">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>

    <div class="auth-brand">
      <span class="brand__mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.1" stroke-linecap="round"><path d="M4 6h16M4 18h16M12 6v12"/></svg>
      </span>
      <span class="brand__txt">
        <span class="brand__name">记工</span>
        <span class="brand__sub">工地记工 · 考勤 · 结算</span>
      </span>
    </div>

    <div class="auth-heading">
      <h3 id="loginTitle">欢迎回来</h3>
      <p class="auth-sub">登录工作台，继续记工对账</p>
    </div>

    <form id="loginForm" novalidate>
      <label class="auth-field">
        <input class="js-field" id="authAccount" type="text" placeholder=" " autocomplete="username">
        <span>手机号 / 用户名</span>
      </label>
      <label class="auth-field auth-field--eye">
        <input class="js-field" id="authPassword" type="password" placeholder=" " autocomplete="current-password">
        <span>密码</span>
        <button type="button" class="auth-eye" data-eye="authPassword" aria-label="显示密码"></button>
      </label>
      <button class="btn btn--primary auth-submit" type="button" id="btnAuthLogin"><span>登录</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button>
    </form>

    <p class="auth-switch">还没有账号？<a href="javascript:;" data-auth="register">免费注册</a></p>
  </div>
</div>

<!-- ================= 注册弹窗 ================= -->
<div class="auth-modal" id="registerModal" role="dialog" aria-modal="true" aria-labelledby="registerTitle">
  <div class="auth-dialog">
    <button type="button" class="auth-close" data-close aria-label="关闭">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>

    <div class="auth-brand">
      <span class="brand__mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.1" stroke-linecap="round"><path d="M4 6h16M4 18h16M12 6v12"/></svg>
      </span>
      <span class="brand__txt">
        <span class="brand__name">记工</span>
        <span class="brand__sub">工地记工 · 考勤 · 结算</span>
      </span>
    </div>

    <div class="auth-heading">
      <h3 id="registerTitle">创建账号</h3>
      <p class="auth-sub">免费注册，网页 + App 双端通用</p>
    </div>

    <form id="registerForm" novalidate>
      <label class="auth-field">
        <input class="js-field" id="regUsername" type="text" maxlength="20" placeholder=" " autocomplete="username">
        <span>用户名</span>
      </label>
      <label class="auth-field">
        <input class="js-field" id="regPhone" type="tel" maxlength="11" placeholder=" " autocomplete="tel">
        <span>手机号</span>
      </label>
      <label class="auth-field auth-field--eye">
        <input class="js-field" id="regPassword" type="password" maxlength="32" placeholder=" " autocomplete="new-password">
        <span>密码（至少 6 位）</span>
        <button type="button" class="auth-eye" data-eye="regPassword" aria-label="显示密码"></button>
      </label>
      <div class="auth-captcha">
        <label class="auth-field">
          <input class="js-field" id="regCaptcha" type="text" maxlength="4" placeholder=" " style="text-transform:uppercase" autocomplete="off">
          <span>验证码</span>
        </label>
        <button type="button" class="auth-captcha-btn" id="regCaptchaBtn" title="点击刷新验证码" aria-label="刷新验证码">
          <img id="regCaptchaImg" src="admin/captcha.php" alt="验证码">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.6-6.4M21 3v6h-6"/></svg>
        </button>
      </div>
      <button class="btn btn--primary auth-submit" type="button" id="btnAuthRegister"><span>注册并登录</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button>
    </form>

    <p class="auth-switch">已有账号？<a href="javascript:;" data-auth="login">立即登录</a></p>
  </div>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>window.__AUTH_INIT = <?php echo $authPopup === 'register' ? "'register'" : "'login'"; ?>;</script>
<script src="js/common.js?v=3"></script>
<script>
(function () {
  'use strict';
  var modals = {
    login: document.getElementById('loginModal'),
    register: document.getElementById('registerModal')
  };
  var captchaImg = document.getElementById('regCaptchaImg');
  var captchaBtn = document.getElementById('regCaptchaBtn');
  function refreshCaptcha() { captchaImg.src = 'admin/captcha.php?t=' + Date.now(); }

  /* 测量浮动标签宽度，供伪元素 mask 挖出等宽边框缺口 */
  var fields = Array.prototype.slice.call(document.querySelectorAll('.auth-field'));
  function syncField(field) {
    var input = field.querySelector('input');
    var label = field.querySelector('span');
    if (!input || !label) return;
    var floated = document.activeElement === input || input.value !== '';
    field.classList.add('is-float');
    var w = Math.ceil(label.getBoundingClientRect().width);
    if (!floated) field.classList.remove('is-float');
    field.style.setProperty('--label-w', w + 'px');
    field.classList.toggle('is-float', floated);
  }
  function syncFields() { fields.forEach(syncField); }
  fields.forEach(function (field) {
    var input = field.querySelector('input');
    if (!input) return;
    input.addEventListener('focus', function () { syncField(field); });
    input.addEventListener('blur', function () { syncField(field); });
    input.addEventListener('input', function () { syncField(field); });
  });
  syncFields();

  function closeAuth() {
    Object.keys(modals).forEach(function (k) { modals[k].classList.remove('is-open'); });
    document.body.style.overflow = '';
  }
  function openAuth(name) {
    closeAuth();
    var key = modals[name] ? name : 'login';
    if (key === 'register') refreshCaptcha();
    modals[key].classList.add('is-open');
    syncFields();
    document.body.style.overflow = 'hidden';
    var first = modals[key].querySelector('input');
    if (first) setTimeout(function () { first.focus({ preventScroll: true }); }, 120);
  }

  document.addEventListener('click', function (e) {
    var trigger = e.target.closest ? e.target.closest('[data-auth]') : null;
    if (trigger) { e.preventDefault(); openAuth(trigger.getAttribute('data-auth')); return; }
    if (e.target.classList && e.target.classList.contains('auth-modal')) { closeAuth(); return; }
    if (e.target.closest && e.target.closest('[data-close]')) { closeAuth(); return; }
    var eye = e.target.closest ? e.target.closest('.auth-eye') : null;
    if (eye) {
      var target = document.getElementById(eye.getAttribute('data-eye'));
      var show = target.type === 'password';
      target.type = show ? 'text' : 'password';
      eye.classList.toggle('is-show', show);
      eye.setAttribute('aria-label', show ? '隐藏密码' : '显示密码');
      return;
    }
    if (captchaBtn.contains(e.target)) { refreshCaptcha(); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAuth(); });

  function loading(btn, on) {
    var label = btn.querySelector('span');
    btn.disabled = on;
    if (on) { btn.setAttribute('data-text', label.textContent); label.textContent = '请稍候…'; }
    else if (btn.getAttribute('data-text')) { label.textContent = btn.getAttribute('data-text'); }
  }

  var btnLogin = document.getElementById('btnAuthLogin');
  btnLogin.addEventListener('click', function () {
    var account = document.getElementById('authAccount').value.trim();
    var password = document.getElementById('authPassword').value;
    if (!account) { toast('请输入手机号或用户名'); return; }
    if (!password) { toast('请输入密码'); return; }
    loading(btnLogin, true);
    apiPost('admin/auth_api.php?action=login', { account: account, password: password })
      .then(function (res) {
        loading(btnLogin, false);
        if (res.code === 0) { toast('登录成功'); setTimeout(function () { location.href = 'index.php'; }, 300); }
        else { toast(res.msg || '登录失败'); }
      }).catch(function () { loading(btnLogin, false); toast('网络异常'); });
  });

  var btnReg = document.getElementById('btnAuthRegister');
  btnReg.addEventListener('click', function () {
    var username = document.getElementById('regUsername').value.trim();
    var phone = document.getElementById('regPhone').value.trim();
    var password = document.getElementById('regPassword').value;
    var captcha = document.getElementById('regCaptcha').value.trim();
    if (!username) { toast('请输入用户名'); return; }
    if (!/^1[3-9]\d{9}$/.test(phone)) { toast('请输入正确的 11 位手机号'); return; }
    if (password.length < 6) { toast('密码至少 6 位'); return; }
    if (!captcha) { toast('请输入验证码'); return; }
    loading(btnReg, true);
    apiPost('admin/auth_api.php?action=register', { username: username, phone: phone, password: password, captcha: captcha })
      .then(function (res) {
        loading(btnReg, false);
        if (res.code === 0) { toast('注册成功'); setTimeout(function () { location.href = 'index.php'; }, 300); }
        else { toast(res.msg || '注册失败'); refreshCaptcha(); }
      }).catch(function () { loading(btnReg, false); toast('网络异常'); });
  });

  window.onFieldEnterLast = function () {
    var active = modals.register.classList.contains('is-open') ? btnReg : btnLogin;
    active.click();
  };

  if (window.__AUTH_INIT === 'register') openAuth('register');
})();
</script>
</body>
</html>
