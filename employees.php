<?php require 'config.php'; require_login(['admin','hr']); $title = 'Employees';

// Predefined POS Positions & Store Branches
$POS_POSITIONS = ['Cashier', 'Senior Cashier', 'Store Supervisor', 'Assistant Manager', 'Store Manager', 'Inventory Staff'];
$STORE_BRANCHES = ['Main Branch', 'Downtown Outlet', 'Warehouse / Hub'];

/* ---------- Save (create / update) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $f  = fn($k) => trim($_POST[$k] ?? '');
  $id = (int)($_POST['id'] ?? 0);
  $pw = $_POST['password'] ?? '';

  try {
    if ($f('emp_code') === '' || $f('first_name') === '' || $f('last_name') === '') throw new Exception('Code, first name and last name are required.');
    if ((float)$f('daily_rate') < 0)                      throw new Exception('Daily rate cannot be negative.');
    if ($f('email') !== '' && !filter_var($f('email'), FILTER_VALIDATE_EMAIL)) throw new Exception('Enter a valid email address.');
    if ($pw !== '' && strlen($pw) < 8)                    throw new Exception('Portal password must be at least 8 characters.');

    $data = [$f('emp_code'), $f('first_name'), $f('last_name'), $f('position'), $f('department'),
             $f('email'), $f('phone'), $f('hire_date') ?: null, (float)$f('daily_rate'),
             in_array($f('status'), ['active','inactive']) ? $f('status') : 'active'];

    if ($id) {
      $pdo->prepare("UPDATE employees SET emp_code=?,first_name=?,last_name=?,position=?,department=?,email=?,phone=?,hire_date=?,daily_rate=?,status=? WHERE id=?")
          ->execute([...$data, $id]);
    } else {
      $pdo->prepare("INSERT INTO employees(emp_code,first_name,last_name,position,department,email,phone,hire_date,daily_rate,status) VALUES(?,?,?,?,?,?,?,?,?,?)")
          ->execute($data);
      $id = (int)$pdo->lastInsertId();
    }
    if ($pw !== '') {
      $pdo->prepare("UPDATE employees SET password=? WHERE id=?")->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
    }
    flash($_POST['id'] ? 'Employee record updated successfully.' : 'Employee registered successfully.');
  } catch (PDOException $x) {
    flash('That employee code already exists.', 'err');
  } catch (Exception $x) {
    flash($x->getMessage(), 'err');
  }
  header('Location: employees.php'); exit;
}

/* ---------- Load data ---------- */
$edit = null;
if (isset($_GET['edit'])) {
  $s = $pdo->prepare("SELECT *, (password IS NOT NULL) AS has_pw FROM employees WHERE id=?");
  $s->execute([(int)$_GET['edit']]); $edit = $s->fetch();
}
$v = fn($k) => e($edit[$k] ?? '');
$nextCode = 'EMP-' . str_pad((string)($pdo->query("SELECT COALESCE(MAX(id),0)+1 FROM employees")->fetchColumn()), 3, '0', STR_PAD_LEFT);

$rows = $pdo->query("SELECT id,emp_code,first_name,last_name,position,department,daily_rate,status,(password IS NOT NULL) AS has_pw FROM employees ORDER BY id DESC")->fetchAll();
$active = count(array_filter($rows, fn($r) => $r['status'] === 'active'));
include 'includes/header.php'; ?>

<style>
  .stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
  }
  .stat-card {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 20px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    display: flex;
    flex-direction: column;
    gap: 6px;
  }
  .stat-card span {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--slate, #64748b);
  }
  .stat-card b {
    font-size: 26px;
    font-weight: 800;
    color: var(--dark, #0f172a);
    letter-spacing: -0.5px;
  }

  .card-form {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 26px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    margin-bottom: 24px;
  }
  .card-form.editing {
    border-left: 4px solid var(--primary, #6366f1);
  }
  .card-form h3 {
    margin: 0 0 16px;
    font-size: 17px;
    font-weight: 700;
    color: var(--dark, #0f172a);
  }

  .sec {
    font-size: 11.5px;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--slate, #64748b);
    margin: 24px 0 12px;
    padding-bottom: 6px;
    border-bottom: 1px solid var(--border, #e2e8f0);
    grid-column: 1/-1;
    font-weight: 700;
  }
  .sec:first-of-type { margin-top: 4px; }

  .hint {
    font-size: 12.5px;
    color: var(--slate, #64748b);
    margin-top: 6px;
    line-height: 1.4;
  }

  .phone-group {
    display: flex;
    align-items: center;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    background: #fff;
    overflow: hidden;
    transition: border-color .15s, box-shadow .15s;
  }
  .phone-group:focus-within {
    border-color: var(--primary, #6366f1);
    box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
  }
  .phone-prefix {
    background: #f8fafc;
    color: var(--slate, #64748b);
    padding: 9px 12px;
    font-weight: 600;
    font-size: 13.5px;
    border-right: 1px solid var(--border, #e2e8f0);
    white-space: nowrap;
  }
  .phone-group input {
    border: 0 !important;
    box-shadow: none !important;
    flex: 1;
    padding: 9px 12px !important;
  }

  .pwrow {
    display: flex;
    gap: 8px;
  }
  .pwrow input {
    flex: 1;
  }
  .pwrow button {
    white-space: nowrap;
    padding: 0 16px;
    background: #f1f5f9;
    color: var(--dark, #0f172a);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    transition: background .15s;
  }
  .pwrow button:hover { background: #e2e8f0; }

  .meter {
    height: 6px;
    background: #f1f5f9;
    border-radius: 4px;
    margin-top: 8px;
    overflow: hidden;
  }
  .meter i {
    display: block;
    height: 100%;
    width: 0;
    transition: width .25s, background .25s;
  }

  .emp {
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .emp .av2 {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: var(--primary-light, #eef2ff);
    color: var(--primary, #6366f1);
    display: grid;
    place-items: center;
    font-weight: 700;
    font-size: 13.5px;
    flex-shrink: 0;
    border: 1px solid var(--border, #e2e8f0);
  }
  .emp small {
    display: block;
    color: var(--slate, #64748b);
    font-size: 11.5px;
  }

  .tools {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
  }
  .tools h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: var(--dark, #0f172a);
  }
  .tools input, .tools select {
    width: auto;
    min-width: 210px;
    padding: 9px 14px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    font: inherit;
    font-size: 13.5px;
    background: #fff;
    outline: none;
    transition: border-color .15s;
  }
  .tools input:focus, .tools select:focus {
    border-color: var(--primary, #6366f1);
    box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
  }

  .badge.ok { background: #dcfce7; color: #166534; font-weight: 700; font-size: 11px; padding: 4px 10px; border-radius: 6px; text-transform: uppercase; letter-spacing: 0.03em; }
  .badge.gray { background: #f1f5f9; color: var(--slate, #64748b); font-weight: 700; font-size: 11px; padding: 4px 10px; border-radius: 6px; text-transform: uppercase; letter-spacing: 0.03em; }
  .badge.off { background: #fee2e2; color: #ef4444; }
  .badge { background: #dcfce7; color: #166534; font-weight: 700; font-size: 11px; padding: 4px 10px; border-radius: 6px; text-transform: uppercase; letter-spacing: 0.03em; display: inline-block; }

  .modern-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13.5px;
  }
  .modern-table th {
    padding: 10px 12px;
    border-bottom: 2px solid var(--border, #e2e8f0);
    text-align: left;
    color: var(--slate, #64748b);
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
  }
  .modern-table td {
    padding: 12px;
    border-bottom: 1px solid #f1f5f9;
    color: var(--dark, #0f172a);
    vertical-align: middle;
  }
  .modern-table tr:last-child td { border-bottom: none; }
  .text-right { text-align: right; }

  .btn-submit {
    padding: 10px 20px;
    background: var(--primary, #6366f1);
    color: #fff;
    border: 0;
    border-radius: var(--radius-sm, 8px);
    font-weight: 600;
    font-size: 13.5px;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(99,102,241,0.2);
    transition: background .15s;
  }
  .btn-submit:hover { background: var(--primary-hover, #4f46e5); }
  .btn-cancel {
    padding: 10px 16px;
    background: #f1f5f9;
    color: var(--dark, #0f172a);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    font-weight: 600;
    font-size: 13.5px;
    text-decoration: none;
    display: inline-block;
    transition: background .15s;
  }
  .btn-cancel:hover { background: #e2e8f0; }
  .btn-edit {
    padding: 6px 14px;
    background: var(--primary-light, #eef2ff);
    color: var(--primary, #6366f1);
    border: 1px solid #c7d2fe;
    border-radius: 6px;
    font-weight: 600;
    font-size: 12px;
    text-decoration: none;
    display: inline-block;
    transition: all .15s;
  }
  .btn-edit:hover { background: #e0e7ff; }
</style>

<!-- Metric Cards -->
<div class="stat-grid">
  <div class="stat-card">
    <span>Total Employees</span>
    <b><?=count($rows)?></b>
  </div>
  <div class="stat-card">
    <span>Active Staff</span>
    <b><?=$active?></b>
  </div>
  <div class="stat-card">
    <span>Inactive Staff</span>
    <b><?=count($rows)-$active?></b>
  </div>
</div>

<!-- ============ Form ============ -->
<div class="card-form <?=$edit?'editing':''?>" id="form">
  <h3><?=$edit ? 'Edit Staff Member — '.e($edit['first_name'].' '.$edit['last_name']) : 'Register New Cashier / Staff'?></h3>
  <form method="post" class="form" autocomplete="off" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
    <?=csrf_field()?>
    <?php if($edit) echo '<input type="hidden" name="id" value="'.(int)$edit['id'].'">'; ?>

    <div class="sec">Personal Information</div>
    <div><label for="fn">First Name *</label><input id="fn" name="first_name" required value="<?=$v('first_name')?>"></div>
    <div><label for="ln">Last Name *</label><input id="ln" name="last_name" required value="<?=$v('last_name')?>"></div>
    <div><label for="em">Email Address</label><input id="em" type="email" name="email" value="<?=$v('email')?>" placeholder="name@example.com"></div>
    <div>
      <label for="ph">Mobile Phone (PH)</label>
      <div class="phone-group">
        <span class="phone-prefix">+63</span>
        <input id="ph" type="tel" name="phone" value="<?=e(preg_replace('/^(\+63|0)?/', '', $edit['phone'] ?? ''))?>" placeholder="9123456789" maxlength="10" pattern="[0-9]{10}">
      </div>
    </div>

    <div class="sec">POS Assignment & Payroll Details</div>
    <div><label for="cd">Employee Code *</label><input id="cd" name="emp_code" required value="<?=$edit ? $v('emp_code') : e($nextCode)?>"></div>
    
    <!-- Position Dropdown -->
    <div>
      <label for="ps">Position *</label>
      <select id="ps" name="position" required>
        <?php foreach($POS_POSITIONS as $pos): ?>
          <option value="<?=e($pos)?>" <?=($edit && $edit['position'] === $pos) ? 'selected' : (!$edit && $pos === 'Cashier' ? 'selected' : '')?>><?=e($pos)?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Branch / Store Dropdown (Replaces Department) -->
    <div>
      <label for="dp">Store Branch *</label>
      <select id="dp" name="department" required>
        <?php foreach($STORE_BRANCHES as $branch): ?>
          <option value="<?=e($branch)?>" <?=($edit && $edit['department'] === $branch) ? 'selected' : ''?>><?=e($branch)?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div><label for="hd">Hire Date</label><input id="hd" type="date" name="hire_date" value="<?=$v('hire_date')?>"></div>
    <div><label for="dr">Daily Rate (<?=CUR?>) *</label><input id="dr" type="number" step="0.01" min="0" name="daily_rate" required value="<?=$v('daily_rate')?>"></div>
    <div>
      <label for="st">Employment Status</label>
      <select id="st" name="status">
        <?php foreach(['active','inactive'] as $o) echo '<option'.(($edit['status'] ?? 'active')===$o?' selected':'').'>'.ucfirst($o).'</option>'; ?>
      </select>
    </div>

    <div class="sec">POS Cashier Portal Access</div>
    <div style="grid-column: 1/-1; max-width: 560px;">
      <label for="pw">Portal Password <?=($edit && $edit['has_pw']) ? '<span class="badge ok">Currently Set</span>' : ''?></label>
      <div class="pwrow" style="margin-top: 6px;">
        <input id="pw" type="password" name="password" minlength="8" autocomplete="new-password"
               placeholder="<?=($edit && $edit['has_pw']) ? 'Leave blank to keep current password' : 'Min. 8 characters (optional)'?>">
        <button type="button" id="showpw">Show</button>
        <button type="button" id="genpw">Generate</button>
      </div>
      <div class="meter" aria-hidden="true"><i id="meter"></i></div>
      <div class="hint" id="pwhint">The employee uses their employee code and this password to sign into the POS terminal.</div>
    </div>

    <div style="grid-column: 1/-1; margin-top: 12px; display: flex; gap: 10px; align-items: center;">
      <button class="btn-submit"><?=$edit ? 'Save Changes' : 'Register Employee'?></button>
      <?php if($edit) echo '<a class="btn-cancel" href="employees.php">Cancel</a>'; ?>
    </div>
  </form>
</div>

<!-- ============ Directory ============ -->
<div class="card-form">
  <div class="tools">
    <h3>Staff Directory</h3>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <input id="q" type="search" placeholder="Search name, code, position…" aria-label="Search employees">
      <select id="sf" aria-label="Filter by status">
        <option value="">All Statuses</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>
    </div>
  </div>
  
  <div style="overflow-x:auto;">
    <table class="modern-table" id="tbl">
      <tr>
        <th>Employee</th>
        <th>Position</th>
        <th>Branch / Location</th>
        <th class="text-right">Daily Rate</th>
        <th>Portal Access</th>
        <th>Status</th>
        <th class="text-right">Actions</th>
      </tr>
      <?php foreach($rows as $r):
        $ini = strtoupper(substr($r['first_name'],0,1).substr($r['last_name'],0,1)); ?>
      <tr data-s="<?=e(strtolower($r['first_name'].' '.$r['last_name'].' '.$r['emp_code'].' '.$r['position'].' '.$r['department']))?>" data-st="<?=e($r['status'])?>">
        <td>
          <div class="emp">
            <div class="av2"><?=e($ini)?></div>
            <div>
              <b style="color:var(--dark);"><?=e($r['first_name'].' '.$r['last_name'])?></b>
              <small><?=e($r['emp_code'])?></small>
            </div>
          </div>
        </td>
        <td style="color:var(--slate);"><?=e($r['position'] ?: '—')?></td>
        <td style="color:var(--slate);"><?=e($r['department'] ?: '—')?></td>
        <td class="text-right" style="font-weight:600;"><?=money($r['daily_rate'])?></td>
        <td><span class="badge <?=$r['has_pw']?'ok':'gray'?>"><?=$r['has_pw']?'Enabled':'Not Set'?></span></td>
        <td><span class="badge<?=$r['status']==='active'?'':' off'?>"><?=e($r['status'])?></span></td>
        <td class="text-right"><a class="btn-edit" href="?edit=<?=$r['id']?>#form">Edit</a></td>
      </tr>
      <?php endforeach; ?>
      <?php if(!$rows) echo '<tr><td colspan="7" style="text-align:center; padding:30px; color:var(--slate);">No staff members registered yet.</td></tr>'; ?>
    </table>
  </div>
  <p class="hint" id="count" style="margin-top: 14px;"></p>
</div>

<script>
const $ = id => document.getElementById(id);

/* ----- Password tools ----- */
const pw = $('pw'), meter = $('meter');
function strength(s){
  let n = 0;
  if (s.length >= 8) n++; if (s.length >= 12) n++;
  if (/[a-z]/.test(s) && /[A-Z]/.test(s)) n++;
  if (/\d/.test(s)) n++; if (/[^A-Za-z0-9]/.test(s)) n++;
  return n;
}
function paint(){
  const n = strength(pw.value), w = pw.value ? Math.max(20, n * 20) : 0;
  meter.style.width = w + '%';
  meter.style.background = n <= 2 ? '#ef4444' : n === 3 ? '#f59e0b' : '#10b981';
}
pw.addEventListener('input', paint);
$('showpw').onclick = e => { const s = pw.type === 'password'; pw.type = s ? 'text' : 'password'; e.target.textContent = s ? 'Hide' : 'Show'; };
$('genpw').onclick = () => {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%';
  const a = new Uint32Array(12); crypto.getRandomValues(a);
  pw.value = Array.from(a, x => chars[x % chars.length]).join('');
  pw.type = 'text'; $('showpw').textContent = 'Hide'; paint();
  navigator.clipboard?.writeText(pw.value).then(() => $('pwhint').textContent = 'Password generated and copied to clipboard.');
};

/* ----- Directory search + filter ----- */
const rows = [...document.querySelectorAll('#tbl tr[data-s]')];
function filter(){
  const q = $('q').value.toLowerCase().trim(), st = $('sf').value; let shown = 0;
  rows.forEach(r => { const ok = (!q || r.dataset.s.includes(q)) && (!st || r.dataset.st === st); r.style.display = ok ? '' : 'none'; if (ok) shown++; });
  $('count').textContent = rows.length ? `Showing ${shown} of ${rows.length} employees` : '';
}
$('q').oninput = filter; $('sf').onchange = filter; filter();
</script>

<?php include 'includes/footer.php'; ?>