<?php require 'config.php';
if (empty($_SESSION['employee'])) { header('Location: login.php?type=employee'); exit; }
$eid = (int)$_SESSION['employee']['id'];
$s = $pdo->prepare("SELECT id,first_name,last_name,status FROM employees WHERE id=?"); $s->execute([$eid]); $m = $s->fetch();
if (!$m || $m['status'] !== 'active') { unset($_SESSION['employee']); header('Location: login.php?type=employee'); exit; }

$prods = $pdo->query("SELECT id,sku,name,category,price,stock,image FROM products WHERE active=1 ORDER BY name")->fetchAll();
foreach ($prods as &$p) { 
  $p['id']=(int)$p['id']; 
  $p['price']=(float)$p['price']; 
  $p['stock']=(int)$p['stock']; 
  $p['category']=(string)($p['category'] ?? 'General');
} 
unset($p);

// Extract unique categories for filter
$categories = array_unique(array_column($prods, 'category'));
sort($categories);

$disc = []; foreach (DISCOUNTS as $k => [$l, $r]) $disc[] = ['key'=>$k, 'label'=>$l, 'rate'=>$r];

$fullName = $m['first_name'].' '.$m['last_name'];
$parts = preg_split('/\s+/', trim($fullName));
$initials = strtoupper(substr($parts[0],0,1) . (count($parts)>1 ? substr(end($parts),0,1) : ''));
$hasLogo = file_exists(__DIR__ . '/assets/logo.png');
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>BrightPOS · <?=APP_NAME?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%234f46e5'/%3E%3Cpath d='M32 14l16 18-16 18-16-18z' fill='%23fff'/%3E%3C/svg%3E">
<style>
:root{--primary:#4f46e5;--primary-hover:#4338ca;--success:#10b981;--danger:#ef4444;--warning:#f59e0b;--dark:#1e293b;--bg:#f8fafc;--border:#e2e8f0;--radius:10px}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--dark);font:14px/1.45 system-ui,-apple-system,sans-serif}

/* Enhanced Header */
.top{background:#fff;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;padding:12px 24px;box-shadow:0 1px 3px rgba(0,0,0,.04)}
.brand{display:flex;align-items:center;gap:12px;text-decoration:none;color:var(--dark)}
.brand img,.brand svg{width:38px;height:38px;border-radius:8px;object-fit:contain}
.brand .title-wrap{display:flex;flex-direction:column}
.brand .app-title{font-weight:800;font-size:18px;letter-spacing:.3px;color:var(--primary);line-height:1.1}
.brand .sub-title{font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.05em}

.user-nav{display:flex;align-items:center;gap:14px}
.user-profile{display:flex;align-items:center;gap:10px;padding-right:8px;border-right:1px solid var(--border)}
.av{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#818cf8);color:#fff;display:grid;place-items:center;font-weight:700;font-size:13px;flex-shrink:0}
.user-info{display:flex;flex-direction:column}
.user-info b{font-size:13.5px;color:var(--dark);line-height:1.2}
.user-info small{font-size:11px;color:#64748b}

.nav-links{display:flex;gap:8px;align-items:center}
.nav-links a{color:var(--primary);text-decoration:none;padding:6px 12px;border-radius:6px;font-weight:600;font-size:13px;transition:background .15s}
.nav-links a:hover{background:#eef2ff}
.nav-links a.logout{color:var(--danger)}
.nav-links a.logout:hover{background:#fee2e2}

.wrap{max-width:1400px;margin:0 auto;padding:24px}
.pos-layout{display:grid;grid-template-columns:1fr 440px;gap:24px;align-items:start}
@media(max-width:1024px){.pos-layout{grid-template-columns:1fr}}

/* Catalog Column */
.catalog-card{background:#fff;border:1px solid var(--border);border-radius:var(--radius);padding:24px;box-shadow:0 1px 3px rgba(0,0,0,.04)}
.store-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}
.store{font-family:Georgia,serif;font-weight:900;text-transform:uppercase;font-size:22px;margin:0;letter-spacing:.5px;color:var(--dark)}

.categories{display:flex;gap:8px;overflow-x:auto;padding-bottom:10px;margin-bottom:16px;scrollbar-width:thin}
.cat-pill{background:#f1f5f9;border:1px solid var(--border);color:#475569;padding:7px 16px;border-radius:20px;font-size:12.5px;font-weight:600;white-space:nowrap;cursor:pointer;transition:all .15s}
.cat-pill:hover{background:#e2e8f0}
.cat-pill.active{background:var(--primary);color:#fff;border-color:var(--primary)}

.search-bar{display:flex;gap:8px;margin-bottom:18px}
.search-bar select{padding:10px 14px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;background:#fff}
#selCat{min-width:170px}
#sel{flex:1}

.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:14px;max-height:calc(100vh - 270px);overflow-y:auto;padding-right:4px}
.pc{background:#fff;border:1px solid var(--border);border-radius:var(--radius);padding:10px;text-align:center;cursor:pointer;display:flex;flex-direction:column;transition:all .15s;position:relative}
.pc:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(0,0,0,.08);border-color:#cbd5e1}
.pc:active{transform:scale(.98)}
.im{aspect-ratio:1;border-radius:8px;overflow:hidden;background:#f1f5f9;position:relative;margin-bottom:8px;display:grid;place-items:center}
.im img{width:100%;height:100%;object-fit:cover}
.im em{font:700 36px Georgia,serif;color:#cbd5e1;font-style:normal}
.pc.out{opacity:.5;cursor:not-allowed;pointer-events:none}
.pc.out .im::after{content:"SOLD OUT";position:absolute;inset:auto 0 0;background:var(--danger);color:#fff;font-size:10px;font-weight:700;padding:3px}
.lb{font-size:12.5px;font-weight:600;color:var(--dark);margin-top:auto;overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.lb small{display:block;color:#64748b;font-weight:400;font-size:11px}
.lb b{display:block;color:var(--primary);margin-top:3px}
.pc.flash{animation:flashAnim .6s ease}
@keyframes flashAnim{0%{box-shadow:0 0 0 3px var(--primary)}100%{box-shadow:none}}

/* Cart & Checkout Column */
.checkout-card{background:#fff;border:1px solid var(--border);border-radius:var(--radius);padding:24px;box-shadow:0 1px 3px rgba(0,0,0,.04);position:sticky;top:20px}
h3{margin:0 0 12px;font-size:15px;font-weight:700;color:var(--dark)}

#lines{max-height:180px;overflow-y:auto;border:1px solid var(--border);border-radius:var(--radius);margin-bottom:16px;background:#fff}
#lines table{width:100%;border-collapse:collapse;font-size:13px}
#lines td{padding:9px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer}
#lines tr:hover{background:#f8fafc}
#lines tr.sel{background:#eff6ff;color:var(--primary);font-weight:500}
#lines .r{text-align:right}
#lines .x{background:none;color:var(--danger);font-size:16px;padding:0 4px;font-weight:bold;cursor:pointer}
.empty{margin:0;padding:28px;color:#94a3b8;font-size:13px;text-align:center}

.f{display:grid;grid-template-columns:135px 1fr;gap:7px 12px;align-items:center;font-size:13px;color:#475569;margin-bottom:16px}
.f input{width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:6px;font:inherit;background:#fff;font-weight:600;color:var(--dark)}
.f input[readonly],.f input[disabled]{background:#f8fafc;color:#64748b}
.f input:focus{outline:2px solid #c7d2fe;border-color:var(--primary)}

.radios{display:flex;flex-wrap:wrap;gap:8px 16px;font-size:12.5px;margin-bottom:16px;padding:12px;background:#f8fafc;border-radius:8px;border:1px solid var(--border)}
.radios label{display:flex;gap:6px;align-items:center;cursor:pointer;font-weight:500}

.act{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-bottom:14px}
button.b{padding:11px 4px;border-radius:6px;color:#fff;font-weight:600;font-size:12px;letter-spacing:.02em;text-transform:uppercase;cursor:pointer;border:0;transition:opacity .15s}
button.b:hover{opacity:.9}
.red{background:var(--danger)}.blue{background:var(--primary)}.yel{background:var(--warning);color:#fff}.dark{background:var(--dark)}

#msg{min-height:22px;font-size:13px;margin-bottom:12px;color:var(--success);font-weight:600;text-align:center}
#msg.err{color:var(--danger)}

.keys{display:grid;grid-template-columns:repeat(4,1fr);grid-auto-rows:44px;gap:6px}
.keys .enter{grid-row:1/6;grid-column:4;font-size:13px;background:var(--primary)}
.k{background:#334155;color:#fff;border-radius:6px;font-size:14.5px;font-weight:600;cursor:pointer;border:0;transition:background .1s}
.k:hover{background:#475569}.k:active{background:var(--primary)}

/* Receipt Dialog */
dialog{border:0;border-radius:12px;padding:0;width:92%;max-width:350px;box-shadow:0 25px 50px -12px rgba(0,0,0,.25)}
dialog::backdrop{background:rgba(0,0,0,.6)}
.rc{padding:24px;font-family:"Courier New",monospace;font-size:13px;color:#000}
.rc h2{margin:0 0 4px;text-align:center;font-family:Georgia,serif;font-size:18px;text-transform:uppercase}
.rc .c{text-align:center;color:#555;font-size:11.5px;margin-bottom:12px}
.rc .row{display:flex;justify-content:space-between;gap:8px;margin:4px 0}
.rc hr{border:0;border-top:1px dashed #999;margin:10px 0}
.rc .tot{font-weight:700;font-size:14.5px}
.rc .acts{display:flex;gap:8px;margin-top:16px}
.rc .acts .b{flex:1;padding:10px}

@media print{
  body > *:not(dialog#rcpt){display:none!important}
  dialog#rcpt{display:block;position:static;box-shadow:none;max-width:none;width:100%}
  dialog#rcpt::backdrop{display:none}
  .rc .acts{display:none}
}
</style></head>
<body>
<header class="top">
  <a class="brand" href="store.php">
    <?php if($hasLogo): ?>
      <img src="assets/logo.png" alt="Logo">
    <?php else: ?>
      <svg viewBox="0 0 64 64"><defs><linearGradient id="lg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6366f1"/><stop offset="1" stop-color="#a5b4fc"/></linearGradient></defs><rect width="64" height="64" rx="14" fill="url(#lg)"/><path d="M32 13l17 19-17 19-17-19z" fill="#fff"/><circle cx="32" cy="32" r="5" fill="#4f46e5"/></svg>
    <?php endif; ?>
    <div class="title-wrap">
      <span class="app-title">BrightPOS</span>
      <span class="sub-title"><?=e(APP_NAME)?></span>
    </div>
  </a>

  <div class="user-nav">
    <div class="user-profile">
      <div class="av"><?=e($initials)?></div>
      <div class="user-info">
        <b><?=e($fullName)?></b>
        <small>Cashier</small>
      </div>
    </div>
    <div class="nav-links">
      <a href="employee_payslips.php">My Payslips</a>
      <a href="logout.php?type=employee" class="logout">Sign out</a>
    </div>
  </div>
</header>

<div class="wrap">
  <div class="pos-layout">
    
    <!-- Left: Catalog & Product Grid -->
    <section class="catalog-card">
      <div class="store-header">
        <h1 class="store"><?=e(APP_NAME)?></h1>
      </div>

      <div class="categories" id="catPills">
        <button type="button" class="cat-pill active" data-cat="">All Products</button>
        <?php foreach($categories as $cat): ?>
          <button type="button" class="cat-pill" data-cat="<?=e($cat)?>"><?=e($cat)?></button>
        <?php endforeach; ?>
      </div>

      <div class="search-bar">
        <select id="selCat" aria-label="Select Category">
          <option value="">-- All Categories --</option>
          <?php foreach($categories as $cat): ?>
            <option value="<?=e($cat)?>"><?=e($cat)?></option>
          <?php endforeach; ?>
        </select>
        <select id="sel" aria-label="Select product">
          <option value="">--------- Quick Select Product ---------</option>
          <?php foreach($prods as $p) echo '<option value="'.$p['id'].'" data-cat="'.e($p['category']).'"'.($p['stock']<=0?' disabled':'').'>'.e($p['name']).' ('.e($p['category']).') - '.CUR.number_format($p['price'],2).'</option>'; ?>
        </select>
        <button class="b red" id="bSearch" type="button" style="padding: 0 18px;">Select</button>
      </div>

      <div class="grid" id="grid"></div>
    </section>

    <!-- Right: Cart & Checkout Panel -->
    <section class="checkout-card">
      <h3>Current Order</h3>
      <div id="lines"></div>
      
      <div class="f">
        <label for="f_name">Item Name:</label><input id="f_name" readonly placeholder="Select an item">
        <label for="f_qty">Quantity:</label><input id="f_qty" inputmode="numeric" autocomplete="off">
        <label for="f_price">Unit Price:</label><input id="f_price" readonly>
        <label>Discount Amt:</label><input id="f_disc" disabled>
        <label>Sub-Total:</label><input id="f_dsc" disabled>
        <label>Total Qty:</label><input id="t_qty" disabled>
        <label>Total Discount:</label><input id="t_disc" disabled>
        <label style="font-weight:700;color:var(--primary)">Grand Total:</label><input id="t_total" disabled style="font-weight:700;color:var(--primary)">
        <label for="f_cash" style="font-weight:700">Cash Given:</label><input id="f_cash" inputmode="decimal" autocomplete="off" style="font-weight:700;border-color:var(--primary)">
        <label style="font-weight:700">Change Due:</label><input id="f_change" disabled style="font-weight:700">
      </div>

      <h3>Discount Options</h3>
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

      <div class="keys">
        <button class="b blue enter k" data-k="ENTER" type="button">ENTER</button>
        <?php foreach([['7','8','9'],['4','5','6'],['1','2','3'],['0','00','.'],['C','⌫','Exact']] as $row) foreach($row as $k)
          echo '<button class="k" type="button" data-k="'.($k==='⌫'?'BS':($k==='Exact'?'EXACT':$k)).'">'.$k.'</button>'; ?>
      </div>
    </section>

  </div>
</div>

<dialog id="rcpt"><div class="rc" id="rbody"></div></dialog>

<script>
const P=<?=json_encode($prods, JSON_HEX_TAG|JSON_HEX_AMP)?>, D=<?=json_encode($disc)?>, CUR=<?=json_encode(CUR)?>, TOKEN=<?=json_encode(csrf())?>, STORE=<?=json_encode(APP_NAME)?>;
const $=id=>document.getElementById(id), r2=x=>Math.round((x+Number.EPSILON)*100)/100;
const f=n=>CUR+r2(n).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const byId=id=>P.find(p=>p.id===id), rate=()=>D.find(d=>d.key===document.querySelector('input[name=disc]:checked').value).rate;
let cart={}, sel=null, target='f_cash', busy=false, activeCategory='', T={gross:0,disc:0,total:0,qty:0};

function msg(t,err){const m=$('msg');m.textContent=t||'';m.className=err?'err':''}

function grid(){
  const filtered = activeCategory ? P.filter(p => p.category === activeCategory) : P;
  $('grid').innerHTML = filtered.map(p => `
    <button type="button" class="pc${p.stock<=0?' out':''}" data-id="${p.id}" ${p.stock<=0?'disabled':''}>
      <span class="im">${p.image?`<img src="${esc(p.image)}" alt="" loading="lazy" onerror="this.remove()">`:''}<em>${esc(p.name.charAt(0))}</em></span>
      <span class="lb">${esc(p.name)}<small>${esc(p.category)}</small><b>${f(p.price)}</b></span>
    </button>`).join('');
}

function updateProductDropdown(filterCat='') {
  const selEl = $('sel');
  const currentVal = selEl.value;
  let html = '<option value="">--------- Quick Select Product ---------</option>';
  const filtered = filterCat ? P.filter(p => p.category === filterCat) : P;
  filtered.forEach(p => {
    html += `<option value="${p.id}" data-cat="${esc(p.category)}" ${p.stock<=0?'disabled':''}>${esc(p.name)} (${esc(p.category)}) - ${CUR}${p.price.toFixed(2)}</option>`;
  });
  selEl.innerHTML = html;
  selEl.value = currentVal;
}

// Category Dropdown Change
$('selCat').onchange = (e) => {
  activeCategory = e.target.value;
  document.querySelectorAll('.cat-pill').forEach(b => {
    b.classList.toggle('active', b.dataset.cat === activeCategory);
  });
  grid();
  updateProductDropdown(activeCategory);
};

// Category Pill Clicks
document.querySelectorAll('.cat-pill').forEach(btn => {
  btn.onclick = () => {
    document.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    activeCategory = btn.dataset.cat;
    $('selCat').value = activeCategory;
    grid();
    updateProductDropdown(activeCategory);
  };
});

function add(id){
  const p=byId(id), q=(cart[id]||0)+1;
  if(q>p.stock){msg('Only '+p.stock+' in stock for '+p.name+'.',1);return}
  cart[id]=q; sel=id; msg(''); render();
}

function totals(){
  let gross=0, qty=0;
  for(const id in cart){gross+=byId(+id).price*cart[id]; qty+=cart[id]}
  const disc=r2(gross*rate()); T={gross:r2(gross), disc, total:r2(gross-disc), qty};
  $('t_qty').value=qty; $('t_disc').value=f(disc); $('t_total').value=f(T.total);
  const cash=parseFloat($('f_cash').value)||0;
  $('f_change').value=(qty && cash>=T.total)?f(cash-T.total):f(0);
}

function render(){
  const ids=Object.keys(cart).map(Number);
  $('lines').innerHTML = ids.length ? '<table>'+ids.map(id=>{
    const p=byId(id);
    return `<tr data-id="${id}" class="${id===sel?'sel':''}">
      <td>${esc(p.name)}<br><small style="color:#64748b">${esc(p.category)}</small></td>
      <td>×${cart[id]}</td>
      <td class="r">${f(p.price*cart[id])}</td>
      <td style="text-align:right"><button class="x" data-rm="${id}" aria-label="Remove ${esc(p.name)}">×</button></td>
    </tr>`}).join('')+'</table>':'<p class="empty">No items in current order — tap products to add.</p>';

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

/* ---------- Numpad Logic ---------- */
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

/* ---------- Save Sale & Checkout with Robust Error Handling ---------- */
$('bSave').onclick = async () => {
  if(busy || !calc()) return; busy=true; $('bSave').disabled=true;
  try{
    const res = await fetch('employee_checkout.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({
        csrf:TOKEN,
        cash:parseFloat($('f_cash').value),
        discount:document.querySelector('input[name=disc]:checked').value,
        items:Object.entries(cart).map(([id,qty])=>({id:+id, qty}))
      })
    });
    
    const text = await res.text();
    let j;
    try {
      j = JSON.parse(text);
    } catch(err) {
      console.error("Server response:", text);
      throw new Error("Server returned an invalid response (Check employee_checkout.php output).");
    }

    if(j.ok){
      for(const id in cart) byId(+id).stock -= cart[id];
      receipt(j.receipt); resetAll(); grid(); msg('Transaction saved successfully.');
    } else {
      msg(j.error || 'Checkout failed.', 1);
    }
  }catch(e){
    msg(e.message || 'Network error during checkout.', 1);
  }
  busy=false; $('bSave').disabled=false;
};

function receipt(r){
  $('rbody').innerHTML = `<h2>${esc(STORE)}</h2><div class="c">${esc(r.no)}<br>${esc(r.date)}<br>Cashier: ${esc(r.cashier)}</div><hr>`
   + r.lines.map(l=>`<div class="row"><span>${esc(l.name)}<br>${l.qty} × ${f(l.price)}</span><span>${f(l.sub)}</span></div>`).join('') + '<hr>'
   + `<div class="row"><span>Subtotal</span><span>${f(r.gross)}</span></div>`
   + (r.disc > 0 ? `<div class="row"><span>${esc(r.dlabel)} (${Math.round(r.rate*100)}%)</span><span>− ${f(r.disc)}</span></div>` : '')
   + `<div class="row tot"><span>TOTAL DUE</span><span>${f(r.total)}</span></div>`
   + `<div class="row"><span>Cash Tendered</span><span>${f(r.cash)}</span></div>`
   + `<div class="row"><span>Change Given</span><span>${f(r.change)}</span></div>`
   + `<hr><div class="c">Thank you for your purchase!</div>`
   + `<div class="acts"><button class="b blue" onclick="print()">Print Receipt</button><button class="b dark" onclick="document.getElementById('rcpt').close()">Close</button></div>`;
  $('rcpt').showModal();
}

grid(); render();
</script>
</body></html>