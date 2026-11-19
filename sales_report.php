<?php require 'config.php'; require_login(['admin']); $title='POS Sales Report';
$a=$_GET['from']??date('Y-m-01');$b=$_GET['to']??date('Y-m-d');
$s=$pdo->prepare("
  SELECT s.*,
         COALESCE(
           NULLIF(TRIM(CONCAT_WS(' ', e.first_name, e.last_name)), ''),
           NULLIF(TRIM(u.full_name), ''),
           'Cashier'
         ) AS full_name,
         (SELECT COALESCE(SUM(qty), 0) FROM sale_items WHERE sale_id=s.id) AS items
  FROM sales s
  LEFT JOIN employees e ON e.id = COALESCE(s.employee_id, s.user_id)
  LEFT JOIN users u ON u.id = s.user_id
  WHERE DATE(s.created_at) BETWEEN ? AND ?
  ORDER BY s.id DESC
");
$s->execute([$a,$b]);$rows=$s->fetchAll();
$tot=array_sum(array_column($rows,'total'));
$t=$pdo->prepare("
  SELECT si.name, SUM(si.qty) q, SUM(si.subtotal) amt
  FROM sale_items si
  JOIN sales s ON s.id=si.sale_id
  WHERE DATE(s.created_at) BETWEEN ? AND ?
  GROUP BY si.name
  ORDER BY amt DESC
  LIMIT 5
");
$t->execute([$a,$b]);$top=$t->fetchAll();
include 'includes/header.php';?>

<style>
  /* Modern 2026 Sales Report Styles */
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
    font-variant-numeric: tabular-nums;
  }

  /* Tables & Cards */
  .report-card {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 24px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    margin-bottom: 24px;
  }
  .report-card h3 {
    margin: 0 0 16px;
    font-size: 16px;
    font-weight: 700;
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
  }
  .modern-table tr:last-child td {
    border-bottom: none;
  }
  .modern-table a {
    color: var(--primary, #6366f1);
    font-weight: 600;
    text-decoration: none;
  }
  .modern-table a:hover {
    text-decoration: underline;
  }
  .modern-table th.text-right,
  .modern-table td.text-right {
    text-align: right;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }
</style>

<!-- Filter Form -->
<form class="report-filter-form noprint" method="get">
  <div>
    <label for="a">From Date</label>
    <input id="a" type="date" name="from" value="<?=e($a)?>">
  </div>
  <div>
    <label for="b">To Date</label>
    <input id="b" type="date" name="to" value="<?=e($b)?>">
  </div>
  <div class="filter-actions" style="flex: unset; min-width: unset;">
    <button type="submit" class="btn-primary">Filter Report</button>
    <button type="button" class="btn-secondary" onclick="print()">Print Report</button>
  </div>
</form>

<!-- Metric Summary Cards -->
<div class="stat-grid">
  <div class="stat-card">
    <span>Total Sales</span>
    <b><?=money($tot)?></b>
  </div>
  <div class="stat-card">
    <span>Transactions</span>
    <b><?=count($rows)?></b>
  </div>
  <div class="stat-card">
    <span>Average Sale</span>
    <b><?=money($rows ? $tot/count($rows) : 0)?></b>
  </div>
</div>

<!-- Top Products Section -->
<div class="report-card">
  <h3>Top Selling Products</h3>
  <?php if(!$top): ?>
    <p style="color: var(--slate); font-size: 13.5px; margin: 0;">No product data available for this date range.</p>
  <?php else: ?>
    <div style="overflow-x:auto;">
      <table class="modern-table">
        <tr>
          <th>Product Name</th>
          <th>Quantity Sold</th>
          <th class="text-right">Total Revenue</th>
        </tr>
        <?php foreach($top as $r): ?>
        <tr>
          <td style="font-weight: 600;"><?=e($r['name'])?></td>
          <td><?=$r['q']?> units</td>
          <td class="text-right" style="font-weight: 600;"><?=money($r['amt'])?></td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Transaction List Section -->
<div class="report-card">
  <h3>Transaction History</h3>
  <div style="overflow-x:auto;">
    <table class="modern-table">
      <tr>
        <th>Receipt No.</th>
        <th>Date & Time</th>
        <th>Cashier</th>
        <th class="text-right">Items</th>
        <th class="text-right">Total Amount</th>
      </tr>
      <?php foreach($rows as $r): ?>
      <tr>
        <td><a href="receipt.php?id=<?=$r['id']?>"><?=e($r['receipt_no'])?></a></td>
        <td style="color: var(--slate);"><?=e($r['created_at'])?></td>
        <td style="font-weight: 500;"><?=e($r['full_name'])?></td>
        <td class="text-right"><?=$r['items']?></td>
        <td class="text-right" style="font-weight: 700; color: var(--primary);"><?=money($r['total'])?></td>
      </tr>
      <?php endforeach; ?>
      <?php if(!$rows): ?>
      <tr>
        <td colspan="5" style="text-align: center; padding: 30px; color: var(--slate);">No transactions found within this date range.</td>
      </tr>
      <?php endif; ?>
    </table>
  </div>
</div>

<?php include 'includes/footer.php';?>