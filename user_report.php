<?php require 'config.php'; require_login(['admin']); $title='User Account Report';
$role=$_GET['role']??''; $st=$_GET['status']??''; $w=[]; $p=[];
if($role!==''){ $w[]='u.role=?'; $p[]=$role; }
if($st!==''){ $w[]='u.status=?'; $p[]=$st; }

$s=$pdo->prepare("SELECT u.*,(SELECT COUNT(*) FROM sales WHERE user_id=u.id) sales_count,(SELECT COALESCE(SUM(total),0) FROM sales WHERE user_id=u.id) sales_total FROM users u".($w?' WHERE '.implode(' AND ',$w):'')." ORDER BY u.id");
$s->execute($p); $rows=$s->fetchAll();
include 'includes/header.php';?>

<style>
  /* Modern 2026 User Report Styles */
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
  .report-meta b { color: var(--dark, #0f172a); }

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
  .badge.disabled { background: #fee2e2; color: #ef4444; }
  .badge.role-admin { background: #eef2ff; color: #4f46e5; }
  .badge.role-hr { background: #fdf4ff; color: #c084fc; }
  .badge.role-cashier { background: #f0fdf4; color: #16a34a; }

  @media print {
    .noprint { display: none !important; }
    .report-card { border: none; box-shadow: none; padding: 0; }
  }
</style>

<!-- Filter Form -->
<form class="report-filter-form noprint" method="get">
  <div>
    <label for="r">User Role</label>
    <select id="r" name="role">
      <option value="">All Roles</option>
      <?php foreach(['admin','hr','cashier'] as $o) echo '<option value="'.$o.'"'.($o===$role?' selected':'').'>'.ucfirst($o).'</option>';?>
    </select>
  </div>
  <div>
    <label for="s">Account Status</label>
    <select id="s" name="status">
      <option value="">All Statuses</option>
      <option value="active"<?=$st=='active'?' selected':''?>>Active</option>
      <option value="disabled"<?=$st=='disabled'?' selected':''?>>Disabled</option>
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
    <span><b><?=count($rows)?></b> user accounts listed</span>
    <span>Generated <?=date('M j, Y g:i A')?></span>
  </div>

  <div style="overflow-x:auto;">
    <table class="modern-table">
      <tr>
        <th>Full Name</th>
        <th>Username</th>
        <th>Role</th>
        <th>Status</th>
        <th>Created Date</th>
        <th class="text-right">Sales Count</th>
        <th class="text-right">Total Sales Generated</th>
      </tr>
      <?php foreach($rows as $r): ?>
      <tr>
        <td style="font-weight: 600; color: var(--dark);"><?=e($r['full_name'])?></td>
        <td style="color: var(--slate);"><?=e($r['username'])?></td>
        <td><span class="badge role-<?=$r['role']?>"><?=e(ucfirst($r['role']))?></span></td>
        <td><span class="badge<?=$r['status']==='active'?'':' disabled'?>"><?=e(ucfirst($r['status']))?></span></td>
        <td style="color: var(--slate);"><?=e($r['created_at'])?></td>
        <td class="text-right"><?=$r['sales_count']?></td>
        <td class="text-right" style="font-weight: 700; color: var(--primary);"><?=money($r['sales_total'])?></td>
      </tr>
      <?php endforeach; ?>
      <?php if(!$rows): ?>
      <tr>
        <td colspan="7" style="text-align: center; padding: 30px; color: var(--slate);">No user accounts found matching the selected filters.</td>
      </tr>
      <?php endif; ?>
    </table>
  </div>
</div>

<?php include 'includes/footer.php';?>