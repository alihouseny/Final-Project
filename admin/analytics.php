<?php
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();

// ── Revenue last 12 months ────────────────────────
$revenueData = $db->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') as month,
           SUM(total) as revenue,
           COUNT(*) as orders
    FROM orders
    WHERE payment_status='paid'
      AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY month
    ORDER BY month ASC
")->fetchAll();

// ── Orders by status ──────────────────────────────
$orderStatus = $db->query("
    SELECT status, COUNT(*) as cnt FROM orders GROUP BY status
")->fetchAll();

// ── Sales by category ─────────────────────────────
$catSales = $db->query("
    SELECT c.name, COALESCE(SUM(oi.total),0) as total
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    LEFT JOIN order_items oi ON oi.product_id = p.id
    GROUP BY c.id, c.name
    ORDER BY total DESC
    LIMIT 6
")->fetchAll();

// ── Top products ──────────────────────────────────
$topProducts = $db->query("
    SELECT p.name, COALESCE(SUM(oi.quantity),0) as sold, COALESCE(SUM(oi.total),0) as revenue
    FROM products p
    LEFT JOIN order_items oi ON oi.product_id = p.id
    GROUP BY p.id, p.name
    ORDER BY sold DESC
    LIMIT 5
")->fetchAll();

// ── New users per month ───────────────────────────
$userGrowth = $db->query("
    SELECT DATE_FORMAT(created_at,'%b') as month, COUNT(*) as cnt
    FROM users
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at,'%Y-%m'), month
    ORDER BY created_at ASC
")->fetchAll();

// ── KPIs ──────────────────────────────────────────
$kpis = [
    'revenue'     => $db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid'")->fetchColumn(),
    'orders'      => $db->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'customers'   => $db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
    'avg_order'   => $db->query("SELECT COALESCE(AVG(total),0) FROM orders WHERE payment_status='paid'")->fetchColumn(),
    'today_rev'   => $db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE(created_at)=CURDATE()")->fetchColumn(),
    'today_orders'=> $db->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn(),
];

// JSON for charts
$revenueLabels  = json_encode(array_column($revenueData, 'month'));
$revenueValues  = json_encode(array_map('floatval', array_column($revenueData, 'revenue')));
$orderCounts    = json_encode(array_map('intval',   array_column($revenueData, 'orders')));
$statusLabels   = json_encode(array_column($orderStatus, 'status'));
$statusValues   = json_encode(array_map('intval', array_column($orderStatus, 'cnt')));
$catLabels      = json_encode(array_column($catSales, 'name'));
$catValues      = json_encode(array_map('floatval', array_column($catSales, 'total')));
$userLabels     = json_encode(array_column($userGrowth, 'month'));
$userValues     = json_encode(array_map('intval', array_column($userGrowth, 'cnt')));
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Analytics — ShopNest Admin</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="icon" type="image/png" href="images/logo.png">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--accent:#e63946;--border:#e5e7eb;--muted:#6b7280;--primary:#1a1a2e;--surface:#f8f9fa}
body{font-family:'DM Sans',sans-serif;background:var(--surface);display:flex;min-height:100vh;color:#111}
.sidebar{width:240px;background:var(--primary);position:fixed;top:0;left:0;bottom:0;overflow-y:auto;z-index:100}
.s-logo{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.1);font-size:1.3rem;font-weight:800;color:#fff;text-decoration:none;display:block}
.s-logo span{color:#e63946}
.s-logo small{display:block;font-size:.7rem;color:rgba(255,255,255,.4);font-weight:400;margin-top:2px}
.s-nav{padding:16px 12px}
.s-sec{font-size:.65rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.3);padding:12px 8px 6px}
.s-link{display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:8px;color:rgba(255,255,255,.7);font-size:.875rem;font-weight:500;text-decoration:none;transition:all .2s;margin-bottom:2px}
.s-link:hover,.s-link.active{background:rgba(255,255,255,.1);color:#fff}
.s-link.active{background:var(--accent)}
.s-link i{width:18px;text-align:center}
.main{margin-left:240px;flex:1}
.topbar{background:#fff;border-bottom:1px solid var(--border);padding:16px 28px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50}
.topbar h2{font-size:1.1rem;font-weight:700}
.content{padding:28px}

/* KPI Cards */
.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:28px}
.kpi{background:#fff;border:1px solid var(--border);border-radius:14px;padding:22px 24px;position:relative;overflow:hidden}
.kpi::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--c,var(--accent))}
.kpi-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.95rem;margin-bottom:14px;background:var(--ic,#fee2e2);color:var(--ic2,var(--accent))}
.kpi-val{font-size:1.7rem;font-weight:800;line-height:1}
.kpi-lbl{font-size:.78rem;color:var(--muted);margin-top:4px;font-weight:500}
.kpi-sub{font-size:.72rem;color:#16a34a;margin-top:6px;font-weight:600}

/* Charts */
.charts-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px}
.chart-card{background:#fff;border:1px solid var(--border);border-radius:14px;padding:24px}
.chart-card.full{grid-column:1/-1}
.chart-title{font-size:.9rem;font-weight:700;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between}
.chart-wrap{position:relative;height:240px}

/* Table */
.top-table{background:#fff;border:1px solid var(--border);border-radius:14px;overflow:hidden;margin-bottom:20px}
.top-table-header{padding:18px 24px;border-bottom:1px solid var(--border);font-size:.9rem;font-weight:700}
table{width:100%;border-collapse:collapse}
th{padding:10px 16px;text-align:left;font-size:.7rem;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:700}
td{padding:13px 16px;border-bottom:1px solid var(--border);font-size:.855rem;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fafafa}
.bar{height:6px;border-radius:3px;background:var(--accent);display:inline-block}

@media(max-width:900px){.charts-grid{grid-template-columns:1fr}}
</style></head><body>

<aside class="sidebar">
  <a href="index.php" class="s-logo">Shop<span>Nest</span><small>Admin Panel</small></a>
  <nav class="s-nav">
    <div class="s-sec">Main</div>
    <a href="index.php"      class="s-link"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
    <a href="analytics.php"  class="s-link active"><i class="fa fa-chart-line"></i> Analytics</a>
    <a href="orders.php"     class="s-link"><i class="fa fa-box"></i> Orders</a>
    <div class="s-sec">Catalog</div>
    <a href="products.php"   class="s-link"><i class="fa fa-tag"></i> Products</a>
    <a href="categories.php" class="s-link"><i class="fa fa-th-large"></i> Categories</a>
    <div class="s-sec">Customers</div>
    <a href="users.php"      class="s-link"><i class="fa fa-users"></i> Users</a>
    <a href="reviews.php"    class="s-link"><i class="fa fa-star"></i> Reviews</a>
    <div class="s-sec">Marketing</div>
    <a href="coupons.php"    class="s-link"><i class="fa fa-percent"></i> Coupons</a>
    <a href="newsletter.php" class="s-link"><i class="fa fa-envelope"></i> Newsletter</a>
    <div style="margin-top:24px;padding-top:16px;border-top:1px solid rgba(255,255,255,.1);">
      <a href="<?= SITE_URL ?>"            class="s-link"><i class="fa fa-external-link-alt"></i> View Store</a>
      <a href="<?= SITE_URL ?>/logout.php" class="s-link" style="color:#f87171"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </div>
  </nav>
</aside>

<div class="main">
  <div class="topbar">
    <h2><i class="fa fa-chart-line" style="color:var(--accent);margin-right:8px;"></i>Analytics Dashboard</h2>
    <span style="font-size:.8rem;color:var(--muted);">Live data — <?= date('M d, Y') ?></span>
  </div>

  <div class="content">

    <!-- KPIs -->
    <div class="kpi-grid">
      <div class="kpi" style="--c:#e63946;--ic:#fee2e2;--ic2:#e63946">
        <div class="kpi-icon"><i class="fa fa-dollar-sign"></i></div>
        <div class="kpi-val"><?= CURRENCY.number_format($kpis['revenue'],0) ?></div>
        <div class="kpi-lbl">Total Revenue</div>
        <div class="kpi-sub">+<?= CURRENCY.number_format($kpis['today_rev'],2) ?> today</div>
      </div>
      <div class="kpi" style="--c:#2563eb;--ic:#dbeafe;--ic2:#2563eb">
        <div class="kpi-icon"><i class="fa fa-box"></i></div>
        <div class="kpi-val"><?= number_format($kpis['orders']) ?></div>
        <div class="kpi-lbl">Total Orders</div>
        <div class="kpi-sub"><?= $kpis['today_orders'] ?> today</div>
      </div>
      <div class="kpi" style="--c:#16a34a;--ic:#dcfce7;--ic2:#16a34a">
        <div class="kpi-icon"><i class="fa fa-users"></i></div>
        <div class="kpi-val"><?= number_format($kpis['customers']) ?></div>
        <div class="kpi-lbl">Customers</div>
      </div>
      <div class="kpi" style="--c:#7c3aed;--ic:#ede9fe;--ic2:#7c3aed">
        <div class="kpi-icon"><i class="fa fa-receipt"></i></div>
        <div class="kpi-val"><?= CURRENCY.number_format($kpis['avg_order'],2) ?></div>
        <div class="kpi-lbl">Avg. Order Value</div>
      </div>
    </div>

    <!-- Charts Row 1 -->
    <div class="charts-grid">
      <!-- Revenue Line Chart -->
      <div class="chart-card full">
        <div class="chart-title">
          📈 Revenue & Orders — Last 12 Months
          <span style="font-size:.75rem;color:var(--muted);font-weight:400;">Monthly breakdown</span>
        </div>
        <div class="chart-wrap" style="height:280px">
          <canvas id="revenueChart"></canvas>
        </div>
      </div>

      <!-- Order Status Donut -->
      <div class="chart-card">
        <div class="chart-title">🥧 Orders by Status</div>
        <div class="chart-wrap">
          <canvas id="statusChart"></canvas>
        </div>
      </div>

      <!-- Category Sales Bar -->
      <div class="chart-card">
        <div class="chart-title">🏷️ Revenue by Category</div>
        <div class="chart-wrap">
          <canvas id="catChart"></canvas>
        </div>
      </div>

      <!-- User Growth -->
      <div class="chart-card">
        <div class="chart-title">👥 New Users — Last 6 Months</div>
        <div class="chart-wrap">
          <canvas id="userChart"></canvas>
        </div>
      </div>
    </div>

    <!-- Top Products Table -->
    <div class="top-table">
      <div class="top-table-header">🏆 Top Selling Products</div>
      <table>
        <thead><tr><th>Product</th><th>Units Sold</th><th>Revenue</th><th>Performance</th></tr></thead>
        <tbody>
        <?php
        $maxSold = max(array_column($topProducts,'sold') ?: [1]);
        foreach ($topProducts as $p):
            $pct = $maxSold > 0 ? ($p['sold'] / $maxSold * 100) : 0;
        ?>
        <tr>
          <td style="font-weight:600;"><?= sanitize($p['name']) ?></td>
          <td style="font-weight:700;color:#2563eb;"><?= $p['sold'] ?></td>
          <td style="font-weight:700;color:#16a34a;"><?= CURRENCY.number_format($p['revenue'],2) ?></td>
          <td style="min-width:120px;">
            <div style="background:#f3f4f6;border-radius:3px;height:6px;width:100%;overflow:hidden;">
              <div style="width:<?= $pct ?>%;height:100%;background:var(--accent);border-radius:3px;"></div>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(!$topProducts): ?>
        <tr><td colspan="4" style="text-align:center;padding:32px;color:var(--muted);">No sales data yet</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

<script>
Chart.defaults.font.family = "'DM Sans', sans-serif";
Chart.defaults.color = '#6b7280';

const colors = ['#e63946','#2563eb','#16a34a','#7c3aed','#f59e0b','#0891b2'];

// Revenue Chart
new Chart(document.getElementById('revenueChart'), {
  type: 'line',
  data: {
    labels: <?= $revenueLabels ?>,
    datasets: [
      {
        label: 'Revenue ($)',
        data: <?= $revenueValues ?>,
        borderColor: '#e63946',
        backgroundColor: 'rgba(230,57,70,.08)',
        borderWidth: 2.5,
        fill: true,
        tension: 0.4,
        pointBackgroundColor: '#e63946',
        pointRadius: 4,
        yAxisID: 'y'
      },
      {
        label: 'Orders',
        data: <?= $orderCounts ?>,
        borderColor: '#2563eb',
        backgroundColor: 'transparent',
        borderWidth: 2,
        borderDash: [5,5],
        tension: 0.4,
        pointRadius: 3,
        yAxisID: 'y1'
      }
    ]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: { legend: { position: 'top' } },
    scales: {
      y:  { position:'left',  beginAtZero:true, grid:{ color:'#f3f4f6' }, ticks:{ callback: v => '$'+v } },
      y1: { position:'right', beginAtZero:true, grid:{ drawOnChartArea:false } }
    }
  }
});

// Status Donut
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: <?= $statusLabels ?>,
    datasets: [{ data: <?= $statusValues ?>, backgroundColor: colors, borderWidth: 0, hoverOffset: 6 }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { position:'bottom', labels:{ padding:16, font:{size:12} } } },
    cutout: '65%'
  }
});

// Category Bar
new Chart(document.getElementById('catChart'), {
  type: 'bar',
  data: {
    labels: <?= $catLabels ?>,
    datasets: [{ label:'Revenue', data: <?= $catValues ?>, backgroundColor: colors, borderRadius: 6, borderWidth: 0 }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend:{ display:false } },
    scales: {
      x: { grid:{ display:false } },
      y: { beginAtZero:true, grid:{ color:'#f3f4f6' }, ticks:{ callback: v => '$'+v } }
    }
  }
});

// User Growth
new Chart(document.getElementById('userChart'), {
  type: 'bar',
  data: {
    labels: <?= $userLabels ?>,
    datasets: [{ label:'New Users', data: <?= $userValues ?>, backgroundColor:'#2563eb', borderRadius:6, borderWidth:0 }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend:{ display:false } },
    scales: {
      x: { grid:{ display:false } },
      y: { beginAtZero:true, ticks:{ stepSize:1 }, grid:{ color:'#f3f4f6' } }
    }
  }
});
</script>
</body></html>
