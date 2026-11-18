<?php require 'config.php'; require_login(); $title='Dashboard';
$q=fn($sql)=>$pdo->query($sql)->fetchColumn();
$today=$q("SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(created_at)=CURDATE()");
$cnt=$q("SELECT COUNT(*) FROM sales WHERE DATE(created_at)=CURDATE()");
$emp=$q("SELECT COUNT(*) FROM employees WHERE status='active'");
$usr=$q("SELECT COUNT(*) FROM users WHERE status='active'");
$low=$pdo->query("SELECT name,stock FROM products WHERE active=1 AND stock<=10 ORDER BY stock LIMIT 5")->fetchAll();

// Fetch last 7 days revenue and transaction counts
$daysData = $pdo->query("
  SELECT DATE(created_at) d, SUM(total) revenue, COUNT(*) txns 
  FROM sales 
  WHERE created_at >= CURDATE() - INTERVAL 6 DAY 
  GROUP BY d 
  ORDER BY d
")->fetchAll(PDO::FETCH_ASSOC);

// Fill missing days with 0 for smooth charting
$chartLabels = [];
$chartRevenue = [];
$chartTxns = [];
for($i=6; $i>=0; $i--) {
    $date = date('Y-m-d', strtotime("-$i day"));
    $chartLabels[] = date('D, M j', strtotime($date));
    $found = null;
    foreach($daysData as $row) {
        if($row['d'] === $date) { $found = $row; break; }
    }
    $chartRevenue[] = $found ? (float)$found['revenue'] : 0;
    $chartTxns[] = $found ? (int)$found['txns'] : 0;
}

include 'includes/header.php';?>

<!-- Include Chart.js from CDN for interactive 2026 graphs -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
    transition: transform .15s ease, box-shadow .15s ease;
  }
  .stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px -4px rgba(99, 102, 241, 0.1);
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
  
  .charts-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
    margin-bottom: 24px;
  }
  @media(max-width: 1024px) {
    .charts-grid { grid-template-columns: 1fr; }
  }

  .dash-card {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 24px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    display: flex;
    flex-direction: column;
  }
  .dash-card h3 {
    margin: 0 0 16px;
    font-size: 16px;
    font-weight: 700;
    color: var(--dark, #0f172a);
    letter-spacing: -0.2px;
  }
  
  .chart-container {
    position: relative;
    flex: 1;
    width: 100%;
    min-height: 280px;
    max-height: 320px;
  }

  /* Low stock table & badges */
  .dash-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13.5px;
  }
  .dash-table td {
    padding: 12px 0;
    border-bottom: 1px solid #f1f5f9;
    color: var(--dark, #0f172a);
  }
  .dash-table tr:last-child td {
    border-bottom: none;
  }
  .badge-stock {
    background: #fee2e2;
    color: #ef4444;
    font-weight: 700;
    font-size: 11px;
    padding: 4px 10px;
    border-radius: 6px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
  }
</style>

<div class="stat-grid">
  <div class="stat-card">
    <span>Today's Sales</span>
    <b><?=money($today)?></b>
  </div>
  <div class="stat-card">
    <span>Transactions Today</span>
    <b><?=$cnt?></b>
  </div>
  <div class="stat-card">
    <span>Active Employees</span>
    <b><?=$emp?></b>
  </div>
  <div class="stat-card">
    <span>Active Users</span>
    <b><?=$usr?></b>
  </div>
</div>

<div class="charts-grid">
  <!-- Main Sales Revenue Chart -->
  <div class="dash-card">
    <h3>Sales Revenue — Last 7 Days</h3>
    <div class="chart-container">
      <canvas id="revenueChart"></canvas>
    </div>
  </div>

  <!-- Low Stock Alerts -->
  <div class="dash-card">
    <h3>Low Stock Alerts</h3>
    <?php if(!$low): ?>
      <div style="flex:1; display:grid; place-items:center; color: var(--slate); font-size: 13.5px;">
        <p>All products are well stocked.</p>
      </div>
    <?php else: ?>
      <table class="dash-table" style="margin-top:auto; margin-bottom:auto;">
        <?php foreach($low as $p): ?>
          <tr>
            <td style="font-weight: 500;"><?=e($p['name'])?></td>
            <td style="text-align: right;"><span class="badge-stock"><?=$p['stock']?> left</span></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>
</div>

<!-- Secondary Transaction Volume Chart Card -->
<div class="dash-card" style="margin-bottom: 24px;">
  <h3>Transaction Volume & Activity</h3>
  <div class="chart-container" style="max-height: 240px;">
    <canvas id="txnChart"></canvas>
  </div>
</div>

<script>
const labels = <?=json_encode($chartLabels)?>;
const revenueData = <?=json_encode($chartRevenue)?>;
const txnData = <?=json_encode($chartTxns)?>;
const currencySymbol = "<?=CUR?>";

// 1. Revenue Line Chart with Gradient Fill
const ctxRev = document.getElementById('revenueChart').getContext('2d');
const gradientRev = ctxRev.createLinearGradient(0, 0, 0, 280);
gradientRev.addColorStop(0, 'rgba(99, 102, 241, 0.25)');
gradientRev.addColorStop(1, 'rgba(99, 102, 241, 0.0)');

new Chart(ctxRev, {
  type: 'line',
  data: {
    labels: labels,
    datasets: [{
      label: 'Revenue',
      data: revenueData,
      borderColor: '#6366f1',
      backgroundColor: gradientRev,
      borderWidth: 3,
      fill: true,
      tension: 0.35,
      pointBackgroundColor: '#6366f1',
      pointBorderColor: '#ffffff',
      pointBorderWidth: 2,
      pointRadius: 4,
      pointHoverRadius: 6
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false },
      tooltip: {
        backgroundColor: '#0f172a',
        titleFont: { family: 'system-ui', size: 13, weight: '700' },
        bodyFont: { family: 'system-ui', size: 13 },
        padding: 12,
        callbacks: {
          label: function(context) {
            return ' Revenue: ' + currencySymbol + Number(context.raw).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
          }
        }
      }
    },
    scales: {
      x: {
        grid: { display: false },
        ticks: { font: { family: 'system-ui', size: 11 }, color: '#64748b' }
      },
      y: {
        grid: { color: '#f1f5f9' },
        ticks: { 
          font: { family: 'system-ui', size: 11 }, 
          color: '#64748b',
          callback: function(value) { return currencySymbol + value; }
        },
        beginAtZero: true
      }
    }
  }
});

// 2. Transaction Volume Bar Chart
const ctxTxn = document.getElementById('txnChart').getContext('2d');
new Chart(ctxTxn, {
  type: 'bar',
  data: {
    labels: labels,
    datasets: [{
      label: 'Transactions',
      data: txnData,
      backgroundColor: 'rgba(16, 185, 129, 0.85)',
      borderRadius: 6,
      borderSkipped: false,
      barPercentage: 0.6
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false },
      tooltip: {
        backgroundColor: '#0f172a',
        titleFont: { family: 'system-ui', size: 13, weight: '700' },
        bodyFont: { family: 'system-ui', size: 13 },
        padding: 12,
        callbacks: {
          label: function(context) {
            return ' Transactions: ' + context.raw;
          }
        }
      }
    },
    scales: {
      x: {
        grid: { display: false },
        ticks: { font: { family: 'system-ui', size: 11 }, color: '#64748b' }
      },
      y: {
        grid: { color: '#f1f5f9' },
        ticks: { 
          font: { family: 'system-ui', size: 11 }, 
          color: '#64748b',
          precision: 0
        },
        beginAtZero: true
      }
    }
  }
});
</script>

<?php include 'includes/footer.php';?>