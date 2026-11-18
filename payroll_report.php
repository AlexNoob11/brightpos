<?php require 'config.php'; require_login(['admin','hr']); $title='Payroll Report';
$st=$_GET['start']??date('Y-m-01'); $en=$_GET['end']??date('Y-m-t');

$s=$pdo->prepare("SELECT p.*,e.emp_code,e.first_name,e.last_name,e.daily_rate FROM payroll p JOIN employees e ON e.id=p.employee_id WHERE p.period_start>=? AND p.period_end<=? ORDER BY p.period_start,e.last_name");
$s->execute([$st,$en]); $rows=$s->fetchAll();

$t=['g'=>0,'d'=>0,'n'=>0];
foreach($rows as $r){
  $t['g'] += $r['gross'];
  $t['d'] += $r['deductions'];
  $t['n'] += $r['net'];
}
include 'includes/header.php';?>

<style>
  /* Modern 2026 Payroll Report Styles */
  .report-filter-form {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 22px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    display: flex;
    gap: 16px;
    align-items: flex-end;
    flex-wrap: wrap;
    margin-bottom: 24px;
  }
  .report-filter-form div {
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1;
    min-width: 180px;
  }
  .report-filter-form label {
    font-size: 12.5px;
    font-weight: 700;
    color: var(--slate, #64748b);
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }
  .report-filter-form input[type=date] {
    padding: 9px 12px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    font: inherit;
    font-size: 13.5px;
    background: #fff;
    color: var(--dark, #0f172a);
    outline: none;
    transition: border-color .15s;
  }
  .report-filter-form input[type=date]:focus {
    border-color: var(--primary, #6366f1);
    box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
  }

  .filter-actions {
    display: flex;
    gap: 8px;
    flex: unset !important;
    min-width: unset !important;
  }
  .filter-actions button {
    padding: 10px 18px;
    border-radius: var(--radius-sm, 8px);
    font-weight: 600;
    font-size: 13.5px;
    cursor: pointer;
    border: 0;
    transition: all .15s;
  }
  .btn-primary { background: var(--primary, #6366f1); color: #fff; box-shadow: 0 2px 4px rgba(99,102,241,0.2); }
  .btn-primary:hover { background: var(--primary-hover, #4f46e5); }
  .btn-secondary { background: #f1f5f9; color: var(--dark, #0f172a); border: 1px solid var(--border, #e2e8f0); }
  .btn-secondary:hover { background: #e2e8f0; }

  /* Stat Cards */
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

  /* Report Card */
  .report-card {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 24px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    margin-bottom: 24px;
  }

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

  @media print {
    .noprint { display: none !important; }
    .report-card { border: none; box-shadow: none; padding: 0; }
  }
</style>

<!-- Filter Form -->
<form class="report-filter-form noprint" method="get">
  <div>
    <label for="a">Period From</label>
    <input id="a" type="date" name="start" value="<?=e($st)?>">
  </div>
  <div>
    <label for="b">Period To</label>
    <input id="b" type="date" name="end" value="<?=e($en)?>">
  </div>
  <div class="filter-actions">
    <button type="submit" class="btn-primary">Filter Report</button>
    <button type="button" class="btn-secondary" onclick="print()">Print Report</button>
  </div>
</form>

<!-- Metric Summary Cards -->
<div class="stat-grid">
  <div class="stat-card">
    <span>Total Gross Pay</span>
    <b><?=money($t['g'])?></b>
  </div>
  <div class="stat-card">
    <span>Total Deductions</span>
    <b><?=money($t['d'])?></b>
  </div>
  <div class="stat-card">
    <span>Total Net Pay</span>
    <b style="color: var(--primary);"><?=money($t['n'])?></b>
  </div>
</div>

<!-- Report Table Card -->
<div class="report-card">
  <div style="overflow-x:auto;">
    <table class="modern-table">
      <tr>
        <th>Employee</th>
        <th>Payroll Period</th>
        <th class="text-right">Days Worked</th>
        <th class="text-right">Daily Rate</th>
        <th class="text-right">Gross Pay</th>
        <th class="text-right">Deductions</th>
        <th class="text-right">Net Pay</th>
      </tr>
      <?php foreach($rows as $r): ?>
      <tr>
        <td>
          <b style="color:var(--dark);"><?=e($r['first_name'].' '.$r['last_name'])?></b>
          <small style="display:block; color:var(--slate); font-size:11.5px;"><?=e($r['emp_code'])?></small>
        </td>
        <td style="color: var(--slate);"><?=e($r['period_start'].' → '.$r['period_end'])?></td>
        <td class="text-right"><?=$r['days_worked']?></td>
        <td class="text-right"><?=money($r['daily_rate'])?></td>
        <td class="text-right" style="font-weight:600;"><?=money($r['gross'])?></td>
        <td class="text-right" style="color: var(--danger);"><?=money($r['deductions'])?></td>
        <td class="text-right" style="font-weight:700; color: var(--primary);"><?=money($r['net'])?></td>
      </tr>
      <?php endforeach; ?>
      <?php if(!$rows): ?>
      <tr>
        <td colspan="7" style="text-align: center; padding: 30px; color: var(--slate);">No payroll records found in this date range.</td>
      </tr>
      <?php endif; ?>
    </table>
  </div>
</div>

<?php include 'includes/footer.php';?>