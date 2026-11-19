<?php
require '../config.php';

if (empty($_SESSION['employee'])) {
    header('Location: ../login.php?type=employee');
    exit;
}

$eid = (int)$_SESSION['employee']['id'];
$s = $pdo->prepare("SELECT id, first_name, last_name, status FROM employees WHERE id = ?");
$s->execute([$eid]);
$m = $s->fetch();

if (!$m || $m['status'] !== 'active') {
    unset($_SESSION['employee']);
    header('Location: ../login.php?type=employee');
    exit;
}

$fullName = trim($m['first_name'] . ' ' . $m['last_name']);
$parts = preg_split('/\s+/', $fullName);
$initials = strtoupper(substr($parts[0] ?? 'E', 0, 1) . (count($parts) > 1 ? substr(end($parts), 0, 1) : ''));
$hasLogo = file_exists(__DIR__ . '/../assets/logo.png');

$cur = defined('CUR') ? CUR : '₱';
$fmt = function ($val) use ($cur) {
    return $cur . number_format((float)$val, 2, '.', ',');
};

$payslips = [];
$tableExists = false;

try {
    $chk = $pdo->query("SHOW TABLES LIKE 'payslips'")->fetchColumn();
    if ($chk) {
        $tableExists = true;
        $cols = $pdo->query("SHOW COLUMNS FROM payslips")->fetchAll(PDO::FETCH_COLUMN);

        $empCol = in_array('employee_id', $cols, true) ? 'employee_id'
                : (in_array('user_id', $cols, true) ? 'user_id' : 'employee_id');

        $orderCol = in_array('period_end', $cols, true) ? 'period_end'
                  : (in_array('created_at', $cols, true) ? 'created_at' : 'id');

        $stmt = $pdo->prepare("SELECT * FROM payslips WHERE {$empCol} = ? ORDER BY {$orderCol} DESC, id DESC");
        $stmt->execute([$eid]);
        $rawRows = $stmt->fetchAll();

        foreach ($rawRows as $r) {
            $period = '';
            if (!empty($r['pay_period'])) {
                $period = (string)$r['pay_period'];
            } elseif (!empty($r['period_start']) || !empty($r['period_end'])) {
                $period = trim(($r['period_start'] ?? '') . ' – ' . ($r['period_end'] ?? ''), ' –');
            } elseif (!empty($r['pay_date'])) {
                $period = (string)$r['pay_date'];
            } else {
                $period = 'Payslip #' . ($r['id'] ?? '');
            }

            $gross = isset($r['gross_pay']) ? (float)$r['gross_pay']
                   : (isset($r['basic_pay']) ? (float)$r['basic_pay'] : 0.0);
            $deductions = isset($r['deductions']) ? (float)$r['deductions']
                        : (isset($r['total_deductions']) ? (float)$r['total_deductions'] : 0.0);
            $net = isset($r['net_pay']) ? (float)$r['net_pay']
                 : round($gross - $deductions, 2);

            $payslips[] = [
                'id'         => (int)($r['id'] ?? 0),
                'period'     => $period,
                'gross'      => $gross,
                'deductions' => $deductions,
                'net'        => $net,
                'status'     => (string)($r['status'] ?? 'Released'),
                'pay_date'   => (string)($r['pay_date'] ?? ($r['created_at'] ?? '')),
            ];
        }
    }
} catch (Throwable $e) {
    $payslips = [];
}

$selectedId = isset($_GET['id']) ? (int)$_GET['id'] : ($payslips[0]['id'] ?? 0);
$activeSlip = null;
foreach ($payslips as $ps) {
    if ($ps['id'] === $selectedId) {
        $activeSlip = $ps;
        break;
    }
}
if (!$activeSlip && !empty($payslips)) {
    $activeSlip = $payslips[0];
}

$totalNet = array_sum(array_column($payslips, 'net'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Payslips · BrightPOS</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%236366f1'/%3E%3Cpath d='M32 14l16 18-16 18-16-18z' fill='%23fff'/%3E%3C/svg%3E">
<style>
:root{
  --primary:#6366f1;--primary-hover:#4f46e5;--primary-light:#eef2ff;
  --success:#10b981;--danger:#f43f5e;--warning:#f59e0b;
  --dark:#0f172a;--slate:#64748b;--bg:#f8fafc;--card-bg:#ffffff;
  --border:#e2e8f0;--radius:14px;--radius-sm:8px;
  --shadow:0 4px 20px -2px rgba(99, 102, 241, 0.06), 0 2px 6px -1px rgba(0, 0, 0, 0.03);
}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--dark);font:14px/1.5 system-ui,-apple-system,sans-serif;display:flex;flex-direction:column;min-height:100vh;-webkit-font-smoothing:antialiased}

.top{background:rgba(255,255,255,0.88);backdrop-filter:blur(12px);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:100}
.top-inner{max-width:1480px;margin:0 auto;padding:12px 28px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}

.brand{display:flex;align-items:center;gap:12px;text-decoration:none;color:var(--dark)}
.brand img,.brand svg{width:36px;height:36px;border-radius:10px;object-fit:contain;box-shadow:0 2px 8px rgba(99,102,241,0.2)}
.brand .app-title{font-weight:800;font-size:18px;letter-spacing:-0.3px;color:var(--dark)}

.user-nav{display:flex;align-items:center;gap:16px}
.user-profile{display:flex;align-items:center;gap:10px;padding-right:16px;border-right:1px solid var(--border)}
.av{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#a855f7);color:#fff;display:grid;place-items:center;font-weight:700;font-size:13px}
.user-info{display:flex;flex-direction:column}
.user-info b{font-size:13px;color:var(--dark);line-height:1.2}
.user-info small{font-size:11px;color:var(--slate)}

.nav-links{display:flex;gap:8px;align-items:center}
.nav-links a{color:var(--primary);text-decoration:none;padding:6px 12px;border-radius:var(--radius-sm);font-weight:600;font-size:13px;transition:all .15s}
.nav-links a:hover{background:var(--primary-light)}
.nav-links a.logout{color:var(--danger)}
.nav-links a.logout:hover{background:#fff1f2}

.wrap{max-width:1480px;width:100%;margin:0 auto;padding:24px;flex:1;display:flex;flex-direction:column;gap:20px}

.page-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.page-head h1{margin:0;font-size:20px;font-weight:800;color:var(--dark)}
.page-head p{margin:2px 0 0;color:var(--slate);font-size:13px}

.btn{padding:9px 16px;border-radius:var(--radius-sm);font-weight:600;font-size:13px;cursor:pointer;border:0;text-decoration:none;display:inline-flex;align-items:center;gap:6px;transition:all .15s}
.btn-primary{background:var(--primary);color:#fff}
.btn-primary:hover{background:var(--primary-hover)}
.btn-ghost{background:#fff;color:var(--dark);border:1px solid var(--border)}
.btn-ghost:hover{background:#f1f5f9}

.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px}
.stat{background:var(--card-bg);border:1px solid var(--border);border-radius:var(--radius);padding:18px 20px;box-shadow:var(--shadow)}
.stat span{display:block;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--slate);margin-bottom:4px}
.stat b{font-size:22px;font-weight:800;color:var(--dark);font-variant-numeric:tabular-nums}

.layout{display:grid;grid-template-columns:1.35fr 1fr;gap:20px;align-items:start}
@media(max-width:1024px){.layout{grid-template-columns:1fr}}

.card{background:var(--card-bg);border:1px solid var(--border);border-radius:var(--radius);padding:22px;box-shadow:var(--shadow)}
.card h2{margin:0 0 14px;font-size:15.5px;font-weight:700;color:var(--dark)}

.tbl{width:100%;border-collapse:collapse;font-size:13px}
.tbl th{text-align:left;padding:10px 12px;border-bottom:2px solid var(--border);color:var(--slate);font-size:11.5px;text-transform:uppercase;letter-spacing:.04em}
.tbl td{padding:11px 12px;border-bottom:1px solid #f1f5f9;color:var(--dark)}
.tbl tr.active-row{background:var(--primary-light)}
.num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}

.badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11.5px;font-weight:700;background:#ecfdf5;color:#047857}
.badge.pending{background:#fffbeb;color:#b45309}

.slip-box{border:1px dashed #cbd5e1;border-radius:var(--radius-sm);padding:18px;background:#fcfcfd}
.slip-line{display:flex;justify-content:space-between;gap:12px;padding:7px 0;border-bottom:1px solid #f1f5f9;font-size:13.5px}
.slip-line:last-child{border-bottom:0}
.slip-total{display:flex;justify-content:space-between;gap:12px;padding-top:12px;margin-top:8px;border-top:2px solid var(--border);font-size:16px;font-weight:800;color:var(--primary);font-variant-numeric:tabular-nums}

.empty{text-align:center;padding:32px 16px;color:var(--slate);font-size:13.5px}

.site-footer{background:rgba(255,255,255,0.85);border-top:1px solid var(--border);padding:14px 0;margin-top:auto}
.footer-inner{max-width:1480px;margin:0 auto;padding:0 28px;text-align:center;color:var(--slate);font-size:13px}

@media print{
  .top,.page-head .noprint,.tbl-col,.site-footer{display:none!important}
  body{background:#fff}
  .layout{grid-template-columns:1fr}
  .card{box-shadow:none;border:0;padding:0}
}
</style>
</head>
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
        <a href="employee_dashboard.php">POS Register</a>
        <a href="employee_payslips.php">My Payslips</a>
        <a href="../logout.php?type=employee" class="logout">Sign out</a>
      </div>
    </div>
  </div>
</header>

<div class="wrap">
  <div class="page-head">
    <div>
      <h1>My Payslips</h1>
      <p>View your pay periods, deductions, and net pay statements.</p>
    </div>
    <div class="noprint" style="display:flex;gap:8px;flex-wrap:wrap">
      <a href="employee_dashboard.php" class="btn btn-ghost">&larr; Back to POS</a>
      <?php if($activeSlip): ?>
        <button type="button" class="btn btn-primary" onclick="window.print()">Print Selected Payslip</button>
      <?php endif; ?>
    </div>
  </div>

  <div class="stats">
    <div class="stat">
      <span>Total Payslips</span>
      <b><?=count($payslips)?></b>
    </div>
    <div class="stat">
      <span>Latest Net Pay</span>
      <b><?=$activeSlip ? $fmt($activeSlip['net']) : $fmt(0)?></b>
    </div>
    <div class="stat">
      <span>Cumulative Net Pay</span>
      <b><?=$fmt($totalNet)?></b>
    </div>
  </div>

  <?php if(!$payslips): ?>
    <div class="card">
      <div class="empty">
        <?php if(!$tableExists): ?>
          No payslip records found yet (`payslips` table is not set up).
        <?php else: ?>
          No payslips have been issued to your account yet.
        <?php endif; ?>
      </div>
    </div>
  <?php else: ?>
    <div class="layout">
      <div class="card tbl-col">
        <h2>Pay History</h2>
        <div style="overflow-x:auto">
          <table class="tbl">
            <thead>
              <tr>
                <th>Pay Period</th>
                <th>Status</th>
                <th class="num">Net Pay</th>
                <th class="num">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($payslips as $ps): ?>
                <?php $isSel = ($activeSlip && $activeSlip['id'] === $ps['id']); ?>
                <tr class="<?=$isSel ? 'active-row' : ''?>">
                  <td>
                    <strong><?=e($ps['period'])?></strong>
                    <?php if($ps['pay_date'] !== ''): ?>
                      <br><small style="color:var(--slate)"><?=e($ps['pay_date'])?></small>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php $stLower = strtolower($ps['status']); ?>
                    <span class="badge <?=($stLower === 'pending' || $stLower === 'draft') ? 'pending' : ''?>"><?=e($ps['status'])?></span>
                  </td>
                  <td class="num"><strong><?=$fmt($ps['net'])?></strong></td>
                  <td class="num">
                    <a href="?id=<?=(int)$ps['id']?>" class="btn btn-ghost" style="padding:5px 10px;font-size:12px">View</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card">
        <h2>Payslip Breakdown</h2>
        <?php if($activeSlip): ?>
          <div class="slip-box">
            <div class="slip-line">
              <span>Employee</span>
              <strong><?=e($fullName)?> (#<?=(int)$eid?>)</strong>
            </div>
            <div class="slip-line">
              <span>Pay Period</span>
              <strong><?=e($activeSlip['period'])?></strong>
            </div>
            <?php if($activeSlip['pay_date'] !== ''): ?>
              <div class="slip-line">
                <span>Pay Date</span>
                <span><?=e($activeSlip['pay_date'])?></span>
              </div>
            <?php endif; ?>
            <div class="slip-line">
              <span>Gross / Basic Pay</span>
              <span class="num"><?=$fmt($activeSlip['gross'])?></span>
            </div>
            <div class="slip-line">
              <span>Deductions</span>
              <span class="num" style="color:var(--danger)">- <?=$fmt($activeSlip['deductions'])?></span>
            </div>
            <div class="slip-total">
              <span>Net Pay</span>
              <span><?=$fmt($activeSlip['net'])?></span>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<footer class="site-footer">
  <div class="footer-inner">
    <span>&copy; <?=date('Y')?> BrightPOS &middot; <?=defined('APP_NAME') ? e(APP_NAME) : 'POS System'?> &mdash; Employee Portal</span>
  </div>
</footer>

</body>
</html>