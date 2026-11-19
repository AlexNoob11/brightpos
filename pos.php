<?php
require 'config.php';
require_login(['admin']);
$title = 'Admin POS Terminal';

$prods = $pdo->query("
  SELECT id, sku, name, price, stock, image
  FROM products
  WHERE active = 1 AND stock > 0
  ORDER BY name
")->fetchAll();

foreach ($prods as &$p) {
  $p['id'] = (int)$p['id'];
  $p['price'] = (float)$p['price'];
  $p['stock'] = (int)$p['stock'];
}
unset($p);

include 'includes/header.php';
?>

<style>
  .admin-pos-note {
    background: var(--primary-light, #eef2ff);
    border: 1px solid #c7d2fe;
    color: var(--dark, #0f172a);
    border-radius: var(--radius-sm, 8px);
    padding: 12px 16px;
    font-size: 13px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
  }
  .admin-pos-note a {
    color: var(--primary, #6366f1);
    font-weight: 600;
    text-decoration: none;
  }
  .admin-pos-note a:hover { text-decoration: underline; }

  .pos-layout {
    display: grid;
    grid-template-columns: 1.6fr 1fr;
    gap: 24px;
    align-items: start;
  }
  @media (max-width: 1024px) {
    .pos-layout { grid-template-columns: 1fr; }
  }

  .pos-catalog {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 22px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    display: flex;
    flex-direction: column;
    gap: 16px;
  }
  .search-input {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    font: inherit;
    font-size: 14px;
    background: #fff;
    color: var(--dark, #0f172a);
    outline: none;
    transition: border-color .15s, box-shadow .15s;
  }
  .search-input:focus {
    border-color: var(--primary, #6366f1);
    box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
  }

  .prods-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap: 12px;
    max-height: 520px;
    overflow-y: auto;
    padding-right: 4px;
  }
  .prod-btn {
    background: #fff;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    padding: 12px;
    text-align: left;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    gap: 6px;
    transition: all .2s cubic-bezier(0.16, 1, 0.3, 1);
    font: inherit;
  }
  .prod-btn:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px -4px rgba(99, 102, 241, 0.12);
    border-color: #cbd5e1;
  }
  .prod-btn:active:not(:disabled) { transform: scale(0.97); }
  .prod-btn:disabled { opacity: 0.45; cursor: not-allowed; }
  .prod-btn b {
    font-size: 13px;
    font-weight: 700;
    color: var(--dark, #0f172a);
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    line-height: 1.3;
  }
  .prod-btn small {
    font-size: 11px;
    color: var(--slate, #64748b);
  }
  .prod-price {
    font-weight: 700;
    font-size: 13px;
    color: var(--primary, #6366f1);
    background: var(--primary-light, #eef2ff);
    padding: 3px 6px;
    border-radius: 4px;
    align-self: flex-start;
    margin-top: auto;
    font-variant-numeric: tabular-nums;
  }

  .cart-panel {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 22px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    display: flex;
    flex-direction: column;
    gap: 16px;
    position: sticky;
    top: 80px;
  }
  .cart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
  }
  .cart-panel h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: var(--dark, #0f172a);
    letter-spacing: -0.2px;
  }
  .btn-clear {
    background: #f1f5f9;
    border: 1px solid var(--border, #e2e8f0);
    color: var(--slate, #64748b);
    font-size: 12px;
    font-weight: 600;
    padding: 5px 10px;
    border-radius: 6px;
    cursor: pointer;
  }
  .btn-clear:hover { background: #e2e8f0; color: var(--dark, #0f172a); }

  .cart-table-wrap {
    max-height: 220px;
    overflow-y: auto;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    background: #fff;
  }
  .cart-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
  }
  .cart-table th {
    background: #f8fafc;
    color: var(--slate, #64748b);
    font-weight: 600;
    padding: 8px 10px;
    text-align: left;
    border-bottom: 1px solid var(--border, #e2e8f0);
    position: sticky;
    top: 0;
  }
  .cart-table td {
    padding: 8px 10px;
    border-bottom: 1px solid #f1f5f9;
    color: var(--dark, #0f172a);
    vertical-align: middle;
  }
  .cart-table input[type="number"] {
    width: 56px;
    padding: 4px 6px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 4px;
    font-weight: 600;
    text-align: center;
  }

  .cart-summary {
    display: flex;
    flex-direction: column;
    gap: 12px;
    border-top: 1px solid var(--border, #e2e8f0);
    padding-top: 14px;
  }
  .total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 16px;
    font-weight: 800;
    color: var(--dark, #0f172a);
    font-variant-numeric: tabular-nums;
  }
  .total-row span:last-child {
    color: var(--primary, #6366f1);
    font-size: 20px;
  }

  .form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }
  .form-group label {
    font-size: 12.5px;
    font-weight: 600;
    color: var(--slate, #64748b);
  }
  .cash-row {
    display: flex;
    gap: 8px;
    align-items: stretch;
  }
  .cash-row input {
    flex: 1;
    padding: 9px 12px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    font: inherit;
    font-size: 14px;
    font-weight: 600;
    outline: none;
    transition: border-color .15s;
  }
  .cash-row input:focus {
    border-color: var(--primary, #6366f1);
    box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
  }
  .btn-exact {
    background: #eef2ff;
    color: var(--primary, #6366f1);
    border: 1px solid #c7d2fe;
    border-radius: var(--radius-sm, 8px);
    padding: 0 12px;
    font-weight: 700;
    font-size: 12px;
    cursor: pointer;
    white-space: nowrap;
  }
  .btn-exact:hover { background: #e0e7ff; }

  .change-display {
    font-size: 13.5px;
    color: var(--slate, #64748b);
    margin: 0;
    font-variant-numeric: tabular-nums;
  }
  .change-display b {
    color: var(--success, #10b981);
    font-size: 15px;
  }

  .btn-pay {
    background: linear-gradient(135deg, var(--primary, #6366f1), #4f46e5);
    color: #fff;
    border: 0;
    padding: 12px;
    border-radius: var(--radius-sm, 8px);
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
    width: 100%;
    transition: opacity .15s, transform .15s;
    box-shadow: 0 4px 12px rgba(99,102,241,0.3);
  }
  .btn-pay:hover:not(:disabled) { opacity: 0.92; transform: translateY(-1px); }
  .btn-pay:active:not(:disabled) { transform: scale(0.98); }
  .btn-pay:disabled { opacity: 0.6; cursor: not-allowed; }

  .btn-rm {
    background: none;
    border: 0;
    color: var(--danger, #f43f5e);
    font-size: 18px;
    font-weight: bold;
    cursor: pointer;
    padding: 2px 6px;
    border-radius: 4px;
    transition: background .15s;
  }
  .btn-rm:hover { background: #fee2e2; }
</style>

<div class="admin-pos-note">
  <span><strong>Admin Counter Mode:</strong> Use this register for walk-in sales or checkout testing without switching to the employee portal.</span>
  <a href="sales_report.php">View Sales Report &rarr;</a>
</div>

<div class="pos-layout">
  <!-- Left: Product Catalog -->
  <div class="pos-catalog">
    <input id="q" class="search-input" placeholder="Search product name or SKU..." aria-label="Search products" autocomplete="off">
    <div class="prods-grid" id="prods"></div>
  </div>

  <!-- Right: Cart & Checkout -->
  <div class="cart-panel">
    <div class="cart-header">
      <h3>Current Sale</h3>
      <button type="button" id="clear-cart" class="btn-clear">Clear</button>
    </div>

    <div class="cart-table-wrap">
      <table id="cart-table" class="cart-table"></table>
    </div>

    <div class="cart-summary">
      <div class="total-row">
        <span>Grand Total</span>
        <span id="tot"><?=CUR?>0.00</span>
      </div>

      <div class="form-group">
        <label for="cash">Cash Received</label>
        <div class="cash-row">
          <input id="cash" type="number" step="0.01" min="0" placeholder="0.00">
          <button type="button" id="exact" class="btn-exact">Exact</button>
        </div>
      </div>

      <p class="change-display">Change Due: <b id="chg"><?=CUR?>0.00</b></p>

      <button id="pay" class="btn-pay" type="button">Complete Sale &amp; Print</button>
      <p id="msg" style="display:none; margin:0; padding:10px; background:#fee2e2; color:#b91c1c; border-radius:6px; font-size:13px; font-weight:600; text-align:center;"></p>
    </div>
  </div>
</div>

<script>
const P = <?=json_encode($prods, JSON_HEX_TAG|JSON_HEX_AMP)?>;
const CUR = <?=json_encode(CUR)?>;
const TOKEN = <?=json_encode(csrf())?>;
let cart = {}, busy = false;

const $ = id => document.getElementById(id);
const f = n => CUR + Number(n || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function showErr(text) {
  const m = $('msg');
  m.textContent = text;
  m.style.display = 'block';
}

function grid() {
  const q = $('q').value.trim().toLowerCase();
  const list = P.filter(p => (p.name + ' ' + p.sku).toLowerCase().includes(q));
  $('prods').innerHTML = list.map(p => `
    <button type="button" class="prod-btn" data-id="${p.id}" ${p.stock <= 0 ? 'disabled' : ''}>
      <b>${esc(p.name)}</b>
      <small>${esc(p.sku)} &middot; ${p.stock > 0 ? p.stock + ' left' : 'Out of stock'}</small>
      <span class="prod-price">${f(+p.price)}</span>
    </button>`).join('') || '<p style="grid-column:1/-1; text-align:center; color:var(--slate); padding:30px;">No products found.</p>';
}

function draw() {
  let t = 0;
  let h = '<tr><th>Item</th><th>Qty</th><th style="text-align:right">Sub</th><th></th></tr>';
  const ids = Object.keys(cart);

  if (ids.length === 0) {
    $('cart-table').innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--slate);padding:20px;">Cart is empty. Select an item to start.</td></tr>';
    $('tot').textContent = f(0);
    $('chg').textContent = f(0);
    return 0;
  }

  for (const id of ids) {
    const p = P.find(x => x.id == id);
    if (!p) continue;
    const q = cart[id];
    const sub = p.price * q;
    t += sub;
    h += `<tr>
      <td>${esc(p.name)}</td>
      <td><input type="number" min="1" max="${p.stock}" value="${q}" data-q="${id}" aria-label="Quantity"></td>
      <td style="text-align:right;font-variant-numeric:tabular-nums">${f(sub)}</td>
      <td style="text-align:right"><button type="button" class="btn-rm" data-rm="${id}" aria-label="Remove">&times;</button></td>
    </tr>`;
  }

  $('cart-table').innerHTML = h;
  $('tot').textContent = f(t);

  const cash = parseFloat($('cash').value) || 0;
  $('chg').textContent = f(Math.max(0, cash - t));
  return t;
}

$('prods').onclick = e => {
  const b = e.target.closest('.prod-btn');
  if (!b || b.disabled) return;
  const id = b.dataset.id, p = P.find(x => x.id == id);
  if (!p || p.stock <= 0) return;
  cart[id] = Math.min((cart[id] || 0) + 1, p.stock);
  $('msg').style.display = 'none';
  draw();
};

$('cart-table').onclick = e => {
  if (e.target.dataset.rm) {
    delete cart[e.target.dataset.rm];
    draw();
  }
};

$('cart-table').onchange = e => {
  const id = e.target.dataset.q;
  if (id) {
    const p = P.find(x => x.id == id);
    const val = parseInt(e.target.value, 10) || 1;
    cart[id] = Math.max(1, Math.min(val, p.stock));
    draw();
  }
};

$('clear-cart').onclick = () => {
  cart = {};
  $('cash').value = '';
  $('msg').style.display = 'none';
  draw();
};

$('exact').onclick = () => {
  const t = draw();
  if (t > 0) {
    $('cash').value = Number(t).toFixed(2);
    draw();
  }
};

$('q').oninput = grid;
$('cash').oninput = draw;

$('pay').onclick = async () => {
  if (busy) return;
  const t = draw();
  $('msg').style.display = 'none';

  if (!Object.keys(cart).length) {
    showErr('Cart is empty.');
    return;
  }

  const cashGiven = parseFloat($('cash').value) || 0;
  if (cashGiven < t) {
    showErr('Cash received is less than the grand total.');
    return;
  }

  busy = true;
  $('pay').disabled = true;

  try {
    const r = await fetch('api_checkout.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({
        csrf: TOKEN,
        cash: cashGiven,
        items: Object.entries(cart).map(([id, qty]) => ({id: +id, qty}))
      })
    });
    const j = await r.json();
    if (j.ok) {
      const rid = j.id || j.sale_id;
      window.location = rid ? ('receipt.php?id=' + rid) : 'sales_report.php';
    } else {
      showErr(j.error || 'Checkout failed.');
    }
  } catch (err) {
    showErr('A network error occurred during checkout.');
  } finally {
    busy = false;
    $('pay').disabled = false;
  }
};

grid();
draw();
</script>

<?php include 'includes/footer.php';?>