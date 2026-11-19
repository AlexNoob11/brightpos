<?php require '../config.php';
if (empty($_SESSION['employee'])) { header('Location: ../login.php?type=employee'); exit; }
$eid = (int)$_SESSION['employee']['id'];
$s = $pdo->prepare("SELECT id,first_name,last_name,status FROM employees WHERE id=?"); $s->execute([$eid]); $m = $s->fetch();
if (!$m || $m['status'] !== 'active') { unset($_SESSION['employee']); header('Location: ../login.php?type=employee'); exit; }

$prods = $pdo->query("SELECT id,sku,name,category,price,stock,image FROM products WHERE active=1 ORDER BY name")->fetchAll();
foreach ($prods as &$p) { 
  $p['id']=(int)$p['id']; 
  $p['price']=(float)$p['price']; 
  $p['stock']=(int)$p['stock']; 
  $p['category']=(string)($p['category'] ?? 'Kitchen Utensils');
} 
unset($p);

$categories = array_unique(array_column($prods, 'category'));
sort($categories);

$disc = []; foreach (DISCOUNTS as $k => [$l, $r]) $disc[] = ['key'=>$k, 'label'=>$l, 'rate'=>$r];

$fullName = $m['first_name'].' '.$m['last_name'];
$parts = preg_split('/\s+/', trim($fullName));
$initials = strtoupper(substr($parts[0],0,1) . (count($parts)>1 ? substr(end($parts),0,1) : ''));
$hasLogo = file_exists(__DIR__ . '/../assets/logo.png');
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>BrightPOS · <?=APP_NAME?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%236366f1'/%3E%3Cpath d='M32 14l16 18-16 18-16-18z' fill='%23fff'/%3E%3C/svg%3E">
<style>
:root{
  --primary:#6366f1;--primary-hover:#4f46e5;--primary-light:#eef2ff;
  --success:#10b981;--danger:#f43f5e;--warning:#f59e0b;
  --dark:#0f172a;--slate:#64748b;--bg:#f8fafc;--card-bg:#ffffff;
  --border:#e2e8f0;--radius:14px;--radius-sm:8px;
  --shadow:0 4px 20px -2px rgba(99, 102, 241, 0.06), 0 2px 6px -1px rgba(0, 0, 0, 0.03);
  --shadow-hover:0 12px 28px -4px rgba(99, 102, 241, 0.12), 0 4px 10px -2px rgba(0, 0, 0, 0.04);
}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--dark);font:14px/1.5 system-ui,-apple-system,sans-serif;display:flex;flex-direction:column;min-height:100vh;-webkit-font-smoothing:antialiased}

/* Ultra-Slim & Glassmorphic Header */
.top{background:rgba(255, 255, 255, 0.85);backdrop-filter:blur(12px);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:100}
.top-inner{max-width:1480px;margin:0 auto;padding:12px 28px;display:flex;justify-content:space-between;align-items:center}

.brand{display:flex;align-items:center;gap:12px;text-decoration:none;color:var(--dark)}
.brand img,.brand svg{width:36px;height:36px;border-radius:10px;object-fit:contain;box-shadow:0 2px 8px rgba(99,102,241,0.2)}
.brand .app-title{font-weight:800;font-size:18px;letter-spacing:-0.3px;color:var(--dark)}

.user-nav{display:flex;align-items:center;gap:16px}
.user-profile{display:flex;align-items:center;gap:10px;padding-right:16px;border-right:1px solid var(--border)}
.av{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#a855f7);color:#fff;display:grid;place-items:center;font-weight:700;font-size:13px;box-shadow:0 2px 6px rgba(99,102,241,0.3)}
.user-info{display:flex;flex-direction:column}
.user-info b{font-size:13px;color:var(--dark);line-height:1.2}
.user-info small{font-size:11px;color:var(--slate)}

.nav-links{display:flex;gap:8px;align-items:center}
.nav-links a{color:var(--primary);text-decoration:none;padding:6px 12px;border-radius:var(--radius-sm);font-weight:600;font-size:13px;transition:all .15s}
.nav-links a:hover{background:var(--primary-light)}
.nav-links a.logout{color:var(--danger)}
.nav-links a.logout:hover{background:#fff1f2}

.wrap{max-width:1480px;width:100%;margin:0 auto;padding:24px;flex:1;display:flex;flex-direction:column;gap:20px}

/* Catalog Card */
.catalog-card{background:var(--card-bg);border:1px solid var(--border);border-radius:var(--radius);padding:22px;box-shadow:var(--shadow)}
.store-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
.store{font-family:Georgia,serif;font-weight:800;font-size:17px;margin:0;letter-spacing:.3px;color:var(--dark)}

.search-bar{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap}
.search-bar select{padding:9px 14px;border:1px solid var(--border);border-radius:var(--radius-sm);font:inherit;font-size:13.5px;background:#fff;color:var(--dark);outline:none;transition:border-color .15s}
.search-bar select:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(99,102,241,0.15)}
#selCat{max-width:160px}
#sel{max-width:320px}

.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(145px,1fr));gap:12px;max-height:400px;overflow-y:auto;padding-right:6px}
.pc{background:#fff;border:1px solid var(--border);border-radius:var(--radius-sm);padding:10px;text-align:center;cursor:pointer;display:flex;flex-direction:column;transition:all .2s cubic-bezier(0.16, 1, 0.3, 1);position:relative}
.pc:hover{transform:translateY(-3px);box-shadow:var(--shadow-hover);border-color:#cbd5e1}
.pc:active{transform:scale(0.97)}
.im{aspect-ratio:1;border-radius:6px;overflow:hidden;background:#f8fafc;position:relative;margin-bottom:8px;display:grid;place-items:center}
.im img{width:100%;height:100%;object-fit:cover}
.im em{font:700 30px Georgia,serif;color:#cbd5e1;font-style:normal}
.pc.out{opacity:.4;cursor:not-allowed;pointer-events:none}
.pc.out .im::after{content:"SOLD OUT";position:absolute;inset:auto 0 0;background:var(--danger);color:#fff;font-size:9px;font-weight:800;padding:3px;letter-spacing:.5px}
.lb{font-size:12.5px;font-weight:600;color:var(--dark);overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;margin-bottom:4px}
.cat-tag{display:block;color:var(--slate);font-weight:400;font-size:11px;margin-bottom:6px}
.price-tag{display:block;color:var(--primary);font-weight:700;font-size:13px;margin-top:auto;background:var(--primary-light);padding:4px 6px;border-radius:4px;font-variant-numeric:tabular-nums}
.pc.flash{animation:flashAnim .6s ease}
@keyframes flashAnim{0%{box-shadow:0 0 0 4px rgba(99,102,241,0.4)}100%{box-shadow:none}}

/* Bottom Panels */
.bottom-panel{display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:stretch}
@media(max-width:1100px){.bottom-panel{grid-template-columns:1fr}}

.panel-card{background:var(--card-bg);border:1px solid var(--border);border-radius:var(--radius);padding:22px;box-shadow:var(--shadow);display:flex;flex-direction:column;justify-content:space-between}
h3{margin:0 0 14px;font-size:14.5px;font-weight:700;color:var(--dark);letter-spacing:-0.2px}

#lines{max-height:190px;overflow-y:auto;border:1px solid var(--border);border-radius:var(--radius-sm);margin-bottom:14px;background:#fff}
#lines table{width:100%;border-collapse:collapse;font-size:13px}
#lines td{padding:9px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer}
#lines tr:hover{background:#f8fafc}
#lines tr.sel{background:var(--primary-light);color:var(--primary);font-weight:600}
#lines .r{text-align:right}
#lines .x{background:none;color:var(--danger);font-size:16px;padding:0 4px;font-weight:bold;cursor:pointer;border:0}
.empty{margin:0;padding:28px;color:var(--slate);font-size:13px;text-align:center}

.f{display:grid;grid-template-columns:135px 1fr;gap:7px 14px;align-items:center;font-size:13px;color:var(--slate);margin-top:auto}
.f input{width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font:inherit;background:#fff;font-weight:600;color:var(--dark);outline:none;transition:border-color .15s}
.f input[readonly],.f input[disabled]{background:#f8fafc;color:#475569}
.f input:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(99,102,241,0.15)}

.radios{display:flex;flex-wrap:wrap;gap:10px 18px;font-size:13px;margin-bottom:14px;padding:12px;background:#f8fafc;border-radius:var(--radius-sm);border:1px solid var(--border)}
.radios label{display:flex;gap:6px;align-items:center;cursor:pointer;font-weight:500;color:var(--dark)}

.act{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:12px}
button.b{padding:11px 4px;border-radius:var(--radius-sm);color:#fff;font-weight:600;font-size:12px;letter-spacing:.03em;text-transform:uppercase;cursor:pointer;border:0;transition:all .15s;box-shadow:0 2px 4px rgba(0,0,0,0.05)}
button.b:hover{opacity:.92;transform:translateY(-1px)}
button.b:active{transform:scale(0.97)}
.red{background:var(--danger)}.blue{background:var(--primary)}.yel{background:var(--warning);color:#fff}.dark{background:var(--dark)}

#msg{min-height:20px;font-size:13px;margin-bottom:10px;color:var(--success);font-weight:600;text-align:center}
#msg.err{color:var(--danger)}

/* Numpad Layout */
.keys{display:grid;grid-template-columns:repeat(4,1fr);grid-template-rows:repeat(5,1fr);gap:7px;margin-top:14px;flex:1;min-height:260px}
.keys .enter{grid-row:1/6;grid-column:4;font-size:14px;background:var(--primary)}
.k{background:#1e293b;color:#fff;border-radius:var(--radius-sm);font-size:15px;font-weight:600;cursor:pointer;border:0;transition:background .1s, transform .1s}
.k:hover{background:#334155}.k:active{background:var(--primary);transform:scale(0.96)}

/* Footer */
.site-footer{background:rgba(255,255,255,0.8);backdrop-filter:blur(8px);border-top:1px solid var(--border);margin-top:auto;padding:14px 0}
.footer-inner{max-width:1480px;margin:0 auto;padding:0 28px;display:flex;justify-content:center;align-items:center;color:var(--slate);font-size:13px;text-align:center}

/* Receipt Dialog */
dialog{border:0;border-radius:var(--radius);padding:0;width:92%;max-width:390px;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25)}
dialog::backdrop{background:rgba(15, 23, 42, 0.6);backdrop-filter:blur(4px)}
.rc{padding:26px;font-family:"Courier New",monospace;font-size:13px;color:#0f172a;background:#fff}
.rc h2{margin:0 0 4px;text-align:center;font-family:Georgia,serif;font-size:18px;text-transform:uppercase;letter-spacing:.5px}
.rc .c{text-align:center;color:#475569;font-size:11.5px;margin-bottom:12px}
.rc .row{display:flex;justify-content:space-between;gap:8px;margin:4px 0}
.rc hr{border:0;border-top:1px dashed #cbd5e1;margin:10px 0}
.rc .tot{font-weight:700;font-size:14.5px}
.rc .acts{display:flex;gap:8px;margin-top:18px}
.rc .acts .b{flex:1;padding:10px;font-family:system-ui,sans-serif}

@media print{
  body > *:not(dialog#rcpt){display:none!important}
  dialog#rcpt{display:block;position:static;box-shadow:none;max-width:none;width:100%}
  dialog#rcpt::backdrop{display:none}
  .rc .acts{display:none}
}
</style></head>
<body>

<header class="top">
  <div class="top-inner">
    <a class="brand" href="employee_dashboard.php">
      <?php if($hasLogo): ?>
        <img src="../assets/logo.png" alt="Logo">
      <?php else: ?>
        <svg viewBox="0 0 64 64"><defs><linearGradient id="lg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6366f1"/><stop offset="1" stop-color="#a855f7"/></linearGradient></defs><rect width="64" height="64" rx="16" fill="url(#lg)"/><path d="M32 13l17 19-17 19-17-19z" fill="#fff"/><circle cx="32" cy="32" r="5" fill="#6366f1"/></svg>
      <?php endif; ?>
      <span class="app-title">BrightPOS</span>
    </a>

    <div class="user-nav">
      <div class="user-profile">
        <div class="av"><?=e($initials)?></div>
        <div class="user-info">
          <b><?=e($fullName)?></b>
          <small>Cashier Portal</small>
        </div>
      </div>
      <div class="nav-links">
        <a href="employee_payslips.php">My Payslips</a>
        <a href="../logout.php?type=employee" class="logout">Sign out</a>
      </div>
    </div>
  </div>
</header>

<div class="wrap">
  
  <!-- Catalog & Product Grid -->
  <section class="catalog-card">
    <div class="store-header">
      <h1 class="store">Product Catalog & Quick Select</h1>
    </div> 

    <div class="search-bar">
      <select id="selCat" aria-label="Filter by category">
        <option value="">All Categories</option>
        <?php foreach($categories as $cat) echo '<option value="'.e($cat).'">'.e($cat).'</option>'; ?>
      </select>
      <select id="sel" aria-label="Select product">
        <option value="">Select Product</option>
        <?php foreach($prods as $p) echo '<option value="'.$p['id'].'" data-cat="'.e($p['category']).'" data-price="'.number_format((float)$p['price'],2,'.','').'"'.($p['stock']<=0?' disabled':'').'>'.e($p['name']).' ('.e($p['category']).') - '.e(CUR).number_format((float)$p['price'],2).'</option>'; ?>
      </select>
      <button class="b red" id="bSearch" type="button" style="padding: 0 22px;">Select</button>
    </div>

    <div class="grid" id="grid"></div>
  </section>

  <!-- Bottom Section: Aligned Order & Checkout Panels -->
  <div class="bottom-panel">
    
    <!-- Left Panel: Current Order Details -->
    <section class="panel-card">
      <div>
        <h3>Current Order Details</h3>
        <div id="lines"></div>
      </div>
      
      <div class="f">
        <label for="f_name">Item Name:</label><input id="f_name" readonly placeholder="Select an item">
        <label for="f_qty">Quantity:</label><input id="f_qty" inputmode="numeric" autocomplete="off">
        <label for="f_price">Unit Price:</label><input id="f_price" readonly>
        <label>Discount Amt:</label><input id="f_disc" disabled>
        <label>Sub-Total:</label><input id="f_dsc" disabled>
        <label>Sales Tax (12%):</label><input id="t_tax" disabled>
        <label>Total Qty:</label><input id="t_qty" disabled>
        <label>Total Discount:</label><input id="t_disc" disabled>
        <label style="font-weight:700;color:var(--primary)">Grand Total:</label><input id="t_total" disabled style="font-weight:700;color:var(--primary)">
        <label for="f_cash" style="font-weight:700">Cash Given:</label><input id="f_cash" inputmode="decimal" autocomplete="off" style="font-weight:700;border-color:var(--primary)">
        <label style="font-weight:700">Change Due:</label><input id="f_change" disabled style="font-weight:700">
      </div>
    </section>

    <!-- Right Panel: Discounts & Numpad -->
    <section class="panel-card">
      <div>
        <h3>Order Discount Options</h3>
        <div class="radios">
          <?php foreach($disc as $d) echo '<label title="'.($d['rate']*100).'% off"><input type="radio" name="disc" value="'.e($d['key']).'"'.($d['key']==='none'?' checked':'').'> '.e($d['label']).'</label>'; ?>
        </div>

        <div class="act">
          <button class="b blue" id="bCalc" type="button">Calc</button>
          <button class="b red" id="bNew" type="button">New</button>
          <button class="b yel" id="bSave" type="button">Checkout</button>
          <button class="b dark" id="bUpd" type="button">Update</button>
        </div>

        <div id="msg" role="status" aria-live="polite"></div>
      </div>

      <div class="keys">
        <button class="b blue enter k" data-k="ENTER" type="button">ENTER</button>
        <?php foreach([['7','8','9'],['4','5','6'],['1','2','3'],['0','00','.'],['C','⌫','Exact']] as $row) foreach($row as $k)
          echo '<button class="k" type="button" data-k="'.($k==='⌫'?'BS':($k==='Exact'?'EXACT':$k)).'">'.$k.'</button>'; ?>
      </div>
    </section>

  </div>

</div>

<footer class="site-footer">
  <div class="footer-inner">
    <span>&copy; <?=date('Y')?> BrightPOS &middot; <?=e(APP_NAME)?> &mdash; Employee POS Portal</span>
  </div>
</footer>

<dialog id="rcpt"><div class="rc" id="rbody"></div></dialog>

<script>
const P=<?=json_encode($prods, JSON_HEX_TAG|JSON_HEX_AMP)?>, D=<?=json_encode($disc)?>, CUR=<?=json_encode(CUR)?>, TOKEN=<?=json_encode(csrf())?>, STORE=<?=json_encode(APP_NAME)?>;
const TAX_RATE = 0.12;
const $=id=>document.getElementById(id), r2=x=>Math.round((x+Number.EPSILON)*100)/100;
const f=n=>CUR+(Math.round((Number(n||0)+Number.EPSILON)*100)/100).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const byId=id=>P.find(p=>p.id===id), rate=()=>D.find(d=>d.key===document.querySelector('input[name=disc]:checked').value).rate;
let cart={}, sel=null, target='f_cash', busy=false, T={gross:0,disc:0,subtotal:0,tax:0,total:0,qty:0};

function msg(t,err){const m=$('msg');m.textContent=t||'';m.className=err?'err':''}

function grid(filterCat=''){
  const filtered = filterCat ? P.filter(p => p.category === filterCat) : P;
  $('grid').innerHTML = filtered.map(p => {
    const priceVal = Number(p.price || 0);
    return `
    <button type="button" class="pc${p.stock<=0?' out':''}" data-id="${p.id}" data-price="${priceVal.toFixed(2)}" ${p.stock<=0?'disabled':''}>
      <span class="im">${p.image?`<img src="../${esc(p.image)}" alt="" loading="lazy" onerror="this.remove()">`:''}<em>${esc(p.name.charAt(0))}</em></span>
      <span class="lb">${esc(p.name)}</span>
      <small class="cat-tag">${esc(p.category)}</small>
      <span class="price-tag">${f(priceVal)}</span>
    </button>`;
  }).join('');
}

function updateProductDropdown(filterCat='') {
  const selEl = $('sel');
  const currentVal = selEl.value;
  let html = '<option value=""> Select Product </option>';
  const filtered = filterCat ? P.filter(p => p.category === filterCat) : P;
  
  filtered.forEach(p => {
    const priceVal = Number(p.price || 0);
    html += `<option value="${p.id}" data-cat="${esc(p.category)}" data-price="${priceVal.toFixed(2)}" ${p.stock<=0?'disabled':''}>${esc(p.name)} (${esc(p.category)}) - ${CUR}${priceVal.toFixed(2)}</option>`;
  });
  selEl.innerHTML = html;
  selEl.value = currentVal;
}

$('selCat').onchange = (e) => {
  const cat = e.target.value;
  grid(cat);
  updateProductDropdown(cat);
};

function add(id){
  const p=byId(id), q=(cart[id]||0)+1;
  if(q>p.stock){msg('Only '+p.stock+' in stock for '+p.name+'.',1);return}
  cart[id]=q; sel=id; msg(''); render();
}

function totals(){
  let gross=0, qty=0;
  for(const id in cart){gross+=byId(+id).price*cart[id]; qty+=cart[id]}
  const disc=r2(gross*rate());
  const subtotal = r2(gross - disc);
  const tax = r2(subtotal * TAX_RATE);
  const total = r2(subtotal + tax);
  
  T={gross:r2(gross), disc, subtotal, tax, total, qty};
  $('t_qty').value=qty; 
  $('t_disc').value=f(disc); 
  $('t_tax').value=f(tax);
  $('t_total').value=f(total);
  
  const cash=parseFloat($('f_cash').value)||0;
  $('f_change').value=(qty && cash>=total)?f(cash-total):f(0);
}

function render(){
  const ids=Object.keys(cart).map(Number);
  $('lines').innerHTML = ids.length ? '<table>'+ids.map(id=>{
    const p=byId(id);
    return `<tr data-id="${id}" class="${id===sel?'sel':''}">
      <td>${esc(p.name)}<br><small style="color:var(--slate)">${esc(p.category)}</small></td>
      <td>×${cart[id]}</td>
      <td class="r">${f(p.price*cart[id])}</td>
      <td style="text-align:right"><button class="x" data-rm="${id}" aria-label="Remove ${esc(p.name)}">×</button></td>
    </tr>`}).join('')+'</table>':'<p class="empty">No items in current order — select products above to begin.</p>';

  if(sel && cart[sel]){
    const p=byId(sel), line=p.price*cart[sel], d=r2(line*rate());
    $('f_name').value=p.name; $('f_qty').value=cart[sel]; $('f_price').value=f(p.price); $('f_disc').value=f(d); $('f_dsc').value=f(line-d);
  } else {
    ['f_name','f_qty','f_price','f_disc','f_dsc'].forEach(i=>$(i).value='');
  }
  totals();
}

function calc(){
  if(!Object.keys(cart).length){msg('Add items to order first.',1); return false}
  const cash=parseFloat($('f_cash').value)||0;
  if(cash<T.total){msg('Cash is short by '+f(T.total-cash)+'.',1); return false}
  totals(); msg('Change due: '+f(cash-T.total)); return true;
}

function resetAll(){cart={}; sel=null; $('f_cash').value=''; document.querySelector('input[name=disc][value=none]').checked=true; render()}

$('grid').onclick = e => { const b=e.target.closest('.pc'); if(b) add(+b.dataset.id); };
$('lines').onclick = e => {
  const rm = e.target.closest('[data-rm]');
  if(rm){const id=+rm.dataset.rm; delete cart[id]; if(sel===id) sel=null; render(); return}
  const tr = e.target.closest('tr'); if(tr){sel=+tr.dataset.id; render()}
};
$('bSearch').onclick = () => {
  const id=+$('sel').value; if(!id){msg('Choose a product from dropdown first.',1); return}
  add(id); const c=document.querySelector(`.pc[data-id="${id}"]`);
  if(c){c.classList.add('flash'); c.scrollIntoView({block:'nearest',behavior:'smooth'}); setTimeout(()=>c.classList.remove('flash'),700)}
};
$('bUpd').onclick = () => {
  if(!sel || !cart[sel]){msg('Select an item in the order list first.',1); return}
  const p=byId(sel), q=parseInt($('f_qty').value,10)||0;
  if(q<=0){delete cart[sel]; sel=null}
  else if(q>p.stock){msg('Only '+p.stock+' in stock for '+p.name+'.',1); return}
  else cart[sel]=q;
  msg(''); render();
};
$('bNew').onclick = () => { if(Object.keys(cart).length && !confirm('Clear current order?')) return; resetAll(); msg('') };
$('bCalc').onclick = calc;
document.querySelectorAll('input[name=disc]').forEach(r => r.onchange = render);
$('f_cash').oninput = totals;
$('f_cash').onfocus = () => target='f_cash';
$('f_qty').onfocus = () => target='f_qty';
$('f_cash').onkeydown = e => { if(e.key==='Enter') calc() };
$('f_qty').onkeydown = e => { if(e.key==='Enter')$('bUpd').click() };

document.querySelectorAll('.k').forEach(b => { b.onmousedown = e => e.preventDefault(); b.onclick = () => key(b.dataset.k) });
function key(k){
  if(k==='ENTER'){if(target==='f_qty'){$('bUpd').click(); target='f_cash'} else calc(); return}
  if(k==='EXACT'){if(T.total>0){$('f_cash').value=T.total.toFixed(2); target='f_cash'; totals()} return}
  const el=$(target); let v=el.value;
  if(k==='C') v=''; else if(k==='BS') v=v.slice(0,-1);
  else if(k==='.'){if(target==='f_qty'||v.includes('.')) return; v=(v||'0')+'.'}
  else v+=k;
  if(target==='f_qty') v=v.replace(/\D/g,'').replace(/^0+(?=\d)/,'');
  el.value=v; if(target==='f_cash') totals();
}

$('bSave').onclick = async () => {
  if(busy || !calc()) return; busy=true; $('bSave').disabled=true;
  try{
    const res = await fetch('employee_checkout.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({
      csrf:TOKEN, cash:parseFloat($('f_cash').value), discount:document.querySelector('input[name=disc]:checked').value,
      items:Object.entries(cart).map(([id,qty])=>({id:+id, qty}))})});
    const j = await res.json();
    if(j.ok){
      for(const id in cart) byId(+id).stock -= cart[id];
      receipt(j.receipt); resetAll(); grid($('selCat').value); updateProductDropdown($('selCat').value); msg('Transaction saved successfully.');
    } else {
      msg(j.error, 1);
    }
  }catch(e){msg('Network error during checkout.', 1)}
  busy=false; $('bSave').disabled=false;
};

function receipt(r){
  const cashTendered = parseFloat($('f_cash').value) || 0;
  const changeGiven = r2(cashTendered - T.total);
  
  $('rbody').innerHTML = `<h2>${esc(STORE)}</h2><div class="c">Official Receipt<br>${esc(r.no)}<br>${esc(r.date)}<br>Cashier: ${esc(r.cashier)}</div><hr>`
   + r.lines.map(l=>`<div class="row"><span>${esc(l.name)}<br>${l.qty} × ${f(l.price)}</span><span>${f(l.sub)}</span></div>`).join('') + '<hr>'
   + `<div class="row"><span>Gross Subtotal</span><span>${f(T.gross)}</span></div>`
   + (T.disc > 0 ? `<div class="row"><span>Discount Applied</span><span>− ${f(T.disc)}</span></div>` : '')
   + `<div class="row"><span>Net Subtotal</span><span>${f(T.subtotal)}</span></div>`
   + `<div class="row"><span>VAT / Sales Tax (12%)</span><span>+ ${f(T.tax)}</span></div>`
   + `<hr><div class="row tot"><span>GRAND TOTAL</span><span>${f(T.total)}</span></div>`
   + `<div class="row"><span>Cash Tendered</span><span>${f(cashTendered)}</span></div>`
   + `<div class="row"><span>Change Due</span><span>${f(changeGiven)}</span></div>`
   + `<hr><div class="c">Thank you for your purchase!<br>Please come again.</div>`
   + `<div class="acts"><button class="b blue" onclick="print()">Print Receipt</button><button class="b dark" onclick="document.getElementById('rcpt').close()">Close</button></div>`;
  $('rcpt').showModal();
}
grid(); updateProductDropdown(); render();
</script>
</body></html>