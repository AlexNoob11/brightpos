<?php require 'config.php'; require_login(['admin','hr']); $title='Run Payroll';
$emps=$pdo->query("SELECT * FROM employees WHERE status='active' ORDER BY last_name")->fetchAll();

if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $ps=$_POST['start']; $pe=$_POST['end']; $n=0;
  if($ps && $pe && $ps <= $pe){
    $pdo->beginTransaction();
    $ins=$pdo->prepare("INSERT INTO payroll(employee_id,period_start,period_end,days_worked,gross,deductions,net,created_by) VALUES(?,?,?,?,?,?,?,?)");
    foreach($emps as $e){
      $d = (float)($_POST['days'][$e['id']] ?? 0);
      if($d <= 0) continue;
      $ded = max(0, (float)($_POST['ded'][$e['id']] ?? 0));
      $g = round($d * $e['daily_rate'], 2);
      $net = max(0, $g - $ded);
      $ins->execute([$e['id'], $ps, $pe, $d, $g, $ded, $net, $_SESSION['user']['id']]);
      $n++;
    }
    $pdo->commit();
    flash("Payroll generated and saved successfully for $n employee(s).");
    header('Location: payroll_report.php?start='.$ps.'&end='.$pe); exit;
  }
  flash('Please enter a valid payroll period date range.','err');
}
include 'includes/header.php';?>

<style>
  /* Modern 2026 Run Payroll Styles */
  .payroll-card {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 26px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    margin-bottom: 24px;
  }
  .payroll-card h3 {
    margin: 0 0 16px;
    font-size: 17px;
    font-weight: 700;
    color: var(--dark, #0f172a);
  }

  .period-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
  }
  .period-grid div {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }
  .period-grid label {
    font-size: 12.5px;
    font-weight: 700;
    color: var(--slate, #64748b);
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }
  .period-grid input[type=date] {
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
  .period-grid input[type=date]:focus {
    border-color: var(--primary, #6366f1);
    box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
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
  
  .modern-table input[type=number] {
    width: 120px;
    padding: 7px 10px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 6px;
    font: inherit;
    font-size: 13px;
    background: #fff;
    color: var(--dark, #0f172a);
    outline: none;
    transition: border-color .15s;
  }
  .modern-table input[type=number]:focus {
    border-color: var(--primary, #6366f1);
    box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
  }
  
  .text-right { text-align: right; }

  .btn-submit {
    padding: 11px 22px;
    background: var(--primary, #6366f1);
    color: #fff;
    border: 0;
    border-radius: var(--radius-sm, 8px);
    font-weight: 600;
    font-size: 13.5px;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(99,102,241,0.2);
    transition: background .15s;
    margin-top: 20px;
  }
  .btn-submit:hover { background: var(--primary-hover, #4f46e5); }
  
  .emp-meta small {
    display: block;
    color: var(--slate, #64748b);
    font-size: 11.5px;
  }
</style>

<form method="post" class="payroll-card">
  <?=csrf_field()?>
  <h3>Payroll Period & Staff Calculation</h3>
  
  <div class="period-grid">
    <div>
      <label for="s">Period Start Date *</label>
      <input id="s" type="date" name="start" required value="<?=date('Y-m-01')?>">
    </div>
    <div>
      <label for="e">Period End Date *</label>
      <input id="e" type="date" name="end" required value="<?=date('Y-m-t')?>">
    </div>
  </div>

  <div style="overflow-x:auto;">
    <table class="modern-table">
      <tr>
        <th>Employee</th>
        <th class="text-right">Daily Rate</th>
        <th>Days Worked</th>
        <th>Deductions (<?=CUR?>)</th>
      </tr>
      <?php foreach($emps as $e): ?>
      <tr>
        <td>
          <div class="emp-meta">
            <b style="color:var(--dark);"><?=e($e['first_name'].' '.$e['last_name'])?></b>
            <small><?=e($e['emp_code'])?> &middot; <?=e($e['position'] ?: 'Staff')?></small>
          </div>
        </td>
        <td class="text-right" style="font-weight:600;"><?=money($e['daily_rate'])?></td>
        <td>
          <input type="number" step="0.5" min="0" max="31" name="days[<?=$e['id']?>]" placeholder="0.0" aria-label="Days worked for <?=e($e['first_name'])?>">
        </td>
        <td>
          <input type="number" step="0.01" min="0" name="ded[<?=$e['id']?>]" value="0.00" aria-label="Deductions for <?=e($e['first_name'])?>">
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(!$emps): ?>
      <tr>
        <td colspan="4" style="text-align: center; padding: 30px; color: var(--slate);">No active employees found to generate payroll.</td>
      </tr>
      <?php endif; ?>
    </table>
  </div>

  <button class="btn-submit">Process & Generate Payroll</button>
</form>

<?php include 'includes/footer.php';?>