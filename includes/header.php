<?php
$user = $_SESSION['user'];
$role = $user['role'];
$cur  = basename($_SERVER['PHP_SELF']);

// Professional line icons (24x24 stroke SVG paths)
function ico($p){
  return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p.'</svg>';
}
$I = [
 'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
 'pos'       => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a1.5 1.5 0 0 0 1.5 1.2h8.7a1.5 1.5 0 0 0 1.5-1.1L21 7H6"/>',
 'products'  => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
 'sales'     => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
 'employees' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.3c2.2.7 3.5 2.6 3.5 5.7"/>',
 'emp_rpt'   => '<path d="M14 3H6a1.5 1.5 0 0 0-1.5 1.5v15A1.5 1.5 0 0 0 6 21h12a1.5 1.5 0 0 0 1.5-1.5V8.5z"/><path d="M14 3v5.5h5.5M8 13h8M8 17h8"/>',
 'payroll'   => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>',
 'pay_rpt'   => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
 'users'     => '<rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>',
 'user_rpt'  => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 11h6M9 15h6"/>',
 'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
 'up'        => '<path d="M12 19V5M5 12l7-7 7 7"/>',
];

// [file, label, icon key, allowed roles]
$groups = [
  'Main' => [
    ['dashboard.php','Dashboard','dashboard',['admin','hr','cashier']],
  ],
  'Sales' => [
 // ['pos.php','Point of Sale','pos',['admin','cashier']],
    ['products.php','Products','products',['admin']],
    ['sales_report.php','POS Sales Report','sales',['admin']],
  ],
  'Human Resources' => [
    ['employees.php','Employee Registration','employees',['admin','hr']],
    ['employee_report.php','Employee Report','emp_rpt',['admin','hr']],
    ['payroll.php','Run Payroll','payroll',['admin','hr']],
    ['payroll_report.php','Payroll Report','pay_rpt',['admin','hr']],
  ],
  'Administration' => [
    ['users.php','User Account Management','users',['admin']],
    ['user_report.php','User Account Report','user_rpt',['admin']],
  ],
];

$parts = preg_split('/\s+/', trim($user['full_name']));
$initials = strtoupper(substr($parts[0],0,1) . (count($parts)>1 ? substr(end($parts),0,1) : ''));
$hasLogo = file_exists(__DIR__ . '/../assets/logo.png');
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($title ?? '')?> · <?=APP_NAME?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%236366f1'/%3E%3Cpath d='M32 14l16 18-16 18-16-18z' fill='%23fff'/%3E%3C/svg%3E">
<link rel="stylesheet" href="assets/style.css">
<style>
:root{
  --primary:#6366f1;--primary-hover:#4f46e5;--primary-light:#eef2ff;
  --success:#10b981;--danger:#f43f5e;--warning:#f59e0b;
  --dark:#0f172a;--slate:#64748b;--bg:#f8fafc;--card-bg:#ffffff;
  --border:#e2e8f0;--radius:14px;--radius-sm:8px;
  --shadow:0 4px 20px -2px rgba(99, 102, 241, 0.06), 0 2px 6px -1px rgba(0, 0, 0, 0.03);
}
html{scroll-behavior:smooth}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*{transition:none!important;animation:none!important}}
body.lock{overflow:hidden}

/* ---------- Reading-progress bar ---------- */
#prog{position:fixed;top:0;left:0;height:3px;width:0;background:linear-gradient(90deg,#6366f1,#a5b4fc);z-index:60;transition:width .1s linear}

/* ---------- Brand ---------- */
.brand{display:flex;align-items:center;gap:12px;padding:22px 20px 16px;color:#fff;text-decoration:none}
.brand img,.brand svg{width:38px;height:38px;border-radius:10px;flex-shrink:0;object-fit:contain;box-shadow:0 2px 8px rgba(99,102,241,0.2)}
.brand span{font-weight:800;font-size:18px;line-height:1.1;letter-spacing:-0.3px}
.brand small{display:block;font-weight:400;font-size:11px;color:#94a3b8;letter-spacing:.06em;text-transform:uppercase;margin-top:2px}

/* ---------- Sidebar nav ---------- */
.side nav{padding:4px 0 12px;scrollbar-width:thin;scrollbar-color:#334155 transparent}
.side nav::-webkit-scrollbar{width:6px}
.side nav::-webkit-scrollbar-thumb{background:#334155;border-radius:6px}
.side nav::-webkit-scrollbar-thumb:hover{background:var(--primary)}
.grp{font-size:11px;text-transform:uppercase;letter-spacing:.09em;color:#64748b;padding:16px 22px 6px;font-weight:700}
.side nav a{display:flex;align-items:center;gap:12px;margin:2px 12px;padding:10px 12px;border-radius:var(--radius-sm);border-left:0;position:relative;color:#cbd5e1;font-weight:500;transition:background .18s,transform .18s,color .18s}
.side nav a svg{width:18px;height:18px;flex-shrink:0;opacity:.75;transition:transform .18s,opacity .18s}
.side nav a:hover{background:rgba(255,255,255,0.06);color:#fff;transform:translateX(3px)}
.side nav a:hover svg{opacity:1;transform:scale(1.08)}
.side nav a.on{background:linear-gradient(135deg,var(--primary),#4f46e5);color:#fff;box-shadow:0 4px 12px rgba(99,102,241,0.35);transform:none;font-weight:600}
.side nav a.on svg{opacity:1}

/* ---------- User block ---------- */
.me{display:flex;align-items:center;gap:12px;padding:16px 18px;border-top:1px solid rgba(255,255,255,0.08);background:rgba(15,23,42,0.3)}
.av{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#a855f7);color:#fff;display:grid;place-items:center;font-weight:700;font-size:13px;flex-shrink:0;box-shadow:0 2px 6px rgba(99,102,241,0.3)}
.me .who{min-width:0;flex:1}
.me .who b{display:block;color:#fff;font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.me .who small{display:block;color:#94a3b8;text-transform:capitalize;font-size:11.5px}
.me .out{color:#cbd5e1;display:grid;place-items:center;width:34px;height:34px;border-radius:var(--radius-sm);transition:background .18s,color .18s}
.me .out svg{width:18px;height:18px}
.me .out:hover{background:rgba(244,63,94,0.15);color:var(--danger)}

/* ---------- Top bar ---------- */
.top{display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;gap:12px;flex-wrap:wrap}
.top h1{margin:0;font-size:22px;letter-spacing:-0.3px;color:var(--dark);font-weight:800}
.top .meta{color:var(--slate);font-size:13.5px;text-align:right}
.top .meta b{display:block;color:var(--dark);font-size:14.5px;font-weight:700}

/* ---------- Animated menu button (mobile) ---------- */
.burger{display:none;position:sticky;top:12px;z-index:7;width:44px;height:44px;padding:0;border-radius:var(--radius-sm);background:var(--card-bg);border:1px solid var(--border);box-shadow:var(--shadow);margin-bottom:12px;transition:transform .15s,background .2s}
.burger:hover{background:var(--primary-light)}.burger:active{transform:scale(.92)}
.burger span{position:absolute;left:12px;right:12px;height:2px;background:var(--dark);border-radius:2px;transition:transform .28s,opacity .2s,top .28s}
.burger span:nth-child(1){top:15px}.burger span:nth-child(2){top:21px}.burger span:nth-child(3){top:27px}
.burger[aria-expanded=true] span:nth-child(1){top:21px;transform:rotate(45deg)}
.burger[aria-expanded=true] span:nth-child(2){opacity:0}
.burger[aria-expanded=true] span:nth-child(3){top:21px;transform:rotate(-45deg)}
.overlay{display:none}

/* ---------- Back-to-top button with progress ring ---------- */
#toTop{position:fixed;right:22px;bottom:22px;width:50px;height:50px;padding:0;border-radius:50%;background:var(--card-bg);color:var(--primary);box-shadow:0 10px 25px -5px rgba(15,23,42,0.15);z-index:40;display:grid;place-items:center;
  opacity:0;visibility:hidden;transform:translateY(16px) scale(.85);transition:opacity .25s,transform .25s,visibility .25s,background .2s,color .2s;border:1px solid var(--border)}
#toTop.show{opacity:1;visibility:visible;transform:none}
#toTop:hover{background:var(--primary);color:#fff;transform:translateY(-4px);border-color:var(--primary)}
#toTop:active{transform:scale(.92)}
#toTop svg{position:absolute;inset:0;width:100%;height:100%}
#toTop .ring{fill:none;stroke:var(--border);stroke-width:2.5}
#toTop .bar{fill:none;stroke:var(--primary);stroke-width:2.5;stroke-linecap:round;transform:rotate(-90deg);transform-origin:center;stroke-dasharray:138.2;stroke-dashoffset:138.2}
#toTop:hover .ring{stroke:rgba(255,255,255,.3)}#toTop:hover .bar{stroke:#fff}
#toTop .arrow{width:18px;height:18px;position:relative;inset:auto}

@media(max-width:860px){
  .burger{display:block}
  .side{box-shadow:none}.side.open{box-shadow:16px 0 50px rgba(15,23,42,0.4)}
  .overlay.show{display:block;position:fixed;inset:0;background:rgba(15,23,42,0.6);z-index:8;backdrop-filter:blur(4px)}
  .top .meta{text-align:left}
  #toTop{right:14px;bottom:14px}
}
@media print{#prog,#toTop,.burger{display:none!important}}
</style></head>
<body>
<div id="prog" aria-hidden="true"></div>
<div class="overlay" id="ov" onclick="toggleMenu(false)"></div>

<aside class="side" id="side" aria-label="Main navigation">
  <a class="brand" href="dashboard.php" aria-label="<?=APP_NAME?> home">
    <?php if($hasLogo): ?>
      <img src="assets/logo.png" alt="">
    <?php else: ?>
      <svg viewBox="0 0 64 64" aria-hidden="true"><defs><linearGradient id="lg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6366f1"/><stop offset="1" stop-color="#a855f7"/></linearGradient></defs>
        <rect width="64" height="64" rx="16" fill="url(#lg)"/><path d="M32 13l17 19-17 19-17-19z" fill="#fff"/><circle cx="32" cy="32" r="5" fill="#6366f1"/></svg>
    <?php endif; ?>
    <span><?=APP_NAME?><small>POS &amp; Payroll</small></span>
  </a>

  <nav>
  <?php foreach($groups as $label => $items):
      $visible = array_filter($items, fn($i) => in_array($role, $i[3], true));
      if(!$visible) continue; ?>
    <div class="grp"><?=e($label)?></div>
    <?php foreach($visible as [$f,$l,$k,$r]): ?>
      <a href="<?=$f?>"<?=$cur===$f ? ' class="on" aria-current="page"' : ''?>><?=ico($I[$k])?><?=e($l)?></a>
    <?php endforeach; ?>
  <?php endforeach; ?>
  </nav>

  <div class="me">
    <div class="av" aria-hidden="true"><?=e($initials)?></div>
    <div class="who"><b><?=e($user['full_name'])?></b><small><?=e($role)?></small></div>
    <a class="out" href="logout.php" title="Sign out" aria-label="Sign out"><?=ico($I['logout'])?></a>
  </div>
</aside>

<main>
  <button class="burger" id="burger" onclick="toggleMenu()" aria-label="Toggle menu" aria-expanded="false" aria-controls="side"><span></span><span></span><span></span></button>
  <div class="top">
    <h1><?=e($title ?? '')?></h1>
    <div class="meta"><b><?=e($user['full_name'])?></b><?=date('l, F j, Y')?></div>
  </div>
  <?=flash()?>

<!-- Back-to-top with scroll-progress ring -->
<button id="toTop" class="noprint" aria-label="Back to top" title="Back to top">
  <svg viewBox="0 0 52 52" aria-hidden="true"><circle class="ring" cx="26" cy="26" r="22"/><circle class="bar" id="bar" cx="26" cy="26" r="22" style="stroke-dasharray:138.2;stroke-dashoffset:138.2"/></svg>
  <?=str_replace('<svg ','<svg class="arrow" ',ico($I['up']))?>
</button>

<script>
const side=document.getElementById('side'),ov=document.getElementById('ov'),bg=document.getElementById('burger');
function toggleMenu(force){
  const open = typeof force==='boolean' ? force : !side.classList.contains('open');
  side.classList.toggle('open',open);ov.classList.toggle('show',open);
  bg.setAttribute('aria-expanded',open);document.body.classList.toggle('lock',open);
}
document.addEventListener('keydown',e=>{if(e.key==='Escape')toggleMenu(false)});
side.querySelectorAll('nav a').forEach(a=>a.addEventListener('click',()=>toggleMenu(false)));

// Keep the active link visible inside the scrolling sidebar
const on=side.querySelector('nav a.on');if(on)on.scrollIntoView({block:'center'});

// Scroll progress bar + back-to-top ring
const prog=document.getElementById('prog'),btn=document.getElementById('toTop'),bar=document.getElementById('bar'),C=138.2;
function onScroll(){
  const h=document.documentElement,max=h.scrollHeight-h.clientHeight,p=max>0?Math.min(1,h.scrollTop/max):0;
  prog.style.width=(p*100)+'%';bar.style.strokeDashoffset=C*(1-p);
  btn.classList.toggle('show',h.scrollTop>300);
}
addEventListener('scroll',onScroll,{passive:true});onScroll();
btn.onclick=()=>scrollTo({top:0,behavior:'smooth'});
</script>