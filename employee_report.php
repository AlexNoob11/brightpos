<?php require 'config.php'; require_login(['admin','hr']); $title='Employee Report';

$dep=$_GET['dept']??''; $st=$_GET['status']??''; $w=[]; $p=[];
if($dep!==''){ $w[]='department=?'; $p[]=$dep; }
if($st!==''){ $w[]='status=?'; $p[]=$st; }

$s=$pdo->prepare("SELECT * FROM employees".($w?' WHERE '.implode(' AND ',$w):'')." ORDER BY last_name");
$s->execute($p); $rows=$s->fetchAll();

$deps=$pdo->query("SELECT DISTINCT department FROM employees WHERE department<>'' ORDER BY 1")->fetchAll(PDO::FETCH_COLUMN);
include 'includes/header.php';?>

<style>
  /* Modern 2026 Employee Report Styles */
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
    min-width: 200px;
  }
  .report-filter-form label {
    font-size: 12.5px;
    font-weight: 700;
    color: var(--slate, #64748b);
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }
  .report-filter-form select {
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
  .report-filter-form select:focus {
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

  /* Report Card */
  .report-card {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 24px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    margin-bottom: 24px;
  }
  .report-meta {
    font-size: 13.5px;
    color: var(--slate, #64748b);
    margin-bottom: 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
  }
  .report-meta b {
    color: var(--dark, #0f172a);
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
  
  .badge {
    background: #dcfce7;
    color: #166534;
    font-weight: 700;
    font-size: 11px;
    padding: 4px 10px;
    border-radius: 6px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    display: inline-block;
  }
  .badge.off { background: #fee2e2; color: #ef4444; }

  @media print {
    .noprint { display: none !important; }
    .report-card { border: none; box-shadow: none; padding: 0; }
  }
</style>

<!-- Filter Form -->
<form class="report-filter-form noprint" method="get">
  <div>
    <label for="d">Store Branch / Location</label>
    <select id="d" name="dept">
      <option value="">All Branches</option>
      <?php foreach($deps as $d) echo '<option'.($d===$dep?' selected':'').'>'.e($d).'</option>';?>
    </select>
  </div>
  <div>
    <label for="s">Employment Status</label>
    <select id="s" name="status">
      <option value="">All Statuses</option>
      <option value="active"<?=$st=='active'?' selected':''?>>Active</option>
      <option value="inactive"<?=$st=='inactive'?' selected':''?>>Inactive</option>
    </select>
  </div>
  <div class="filter-actions">
    <button type="submit" class="btn-primary">Filter Report</button>
    <button type="button" class="btn-secondary" onclick="print()">Print Report</button>
  </div>
</form>

<!-- Report Output Card -->
<div class="report-card">
  <div class="report-meta">
    <span><b><?=count($rows)?></b> employees listed</span>
    <span>Generated <?=date('M j, Y g:i A')?></span>
  </div>

  <div style="overflow-x:auto;">
    <table class="modern-table">
      <tr>
        <th>Code</th>
        <th>Employee Name</th>
        <th>Position</th>
        <th>Branch / Location</th>
        <th>Contact Info</th>
        <th>Hired Date</th>
        <th class="text-right">Daily Rate</th>
        <th>Status</th>
      </tr>
      <?php foreach($rows as $r): 
        $phoneFormatted = $r['phone'] ? ('+63 ' . preg_replace('/^(\+63|0)?/', '', $r['phone'])) : '—';
      ?>
      <tr>
        <td style="font-weight: 600; color: var(--primary);"><?=e($r['emp_code'])?></td>
        <td style="font-weight: 600; color: var(--dark);"><?=e($r['first_name'].' '.$r['last_name'])?></td>
        <td style="color: var(--slate);"><?=e($r['position'] ?: '—')?></td>
        <td style="color: var(--slate);"><?=e($r['department'] ?: '—')?></td>
        <td>
          <div style="font-size:13px;"><?=e($r['email'] ?: 'No email')?></div>
          <small style="color: var(--slate);"><?=$phoneFormatted?></small>
        </td>
        <td style="color: var(--slate);"><?=e($r['hire_date'] ?: '—')?></td>
        <td class="text-right" style="font-weight: 600;"><?=money($r['daily_rate'])?></td>
        <td><span class="badge<?=$r['status']==='active'?'':' off'?>"><?=e($r['status'])?></span></td>
      </tr>
      <?php endforeach; ?>
      <?php if(!$rows): ?>
      <tr>
        <td colspan="8" style="text-align: center; padding: 30px; color: var(--slate);">No employee records found matching the selected filters.</td>
      </tr>
      <?php endif; ?>
    </table>
  </div>
</div>

<?php include 'includes/footer.php';?>