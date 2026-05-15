<?php
require_once '../includes/functions.php';
requireAdmin();

// WhatsApp notification trigger
$waNotify = $_SESSION['wa_notify'] ?? null;
if ($waNotify) unset($_SESSION['wa_notify']);
$db = getDB();

$stats = [
    'orders'   => $db->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'revenue'  => $db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid'")->fetchColumn(),
    'products' => $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn(),
    'users'    => $db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
    'today'    => $db->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn(),
    'new_users'=> $db->query("SELECT COUNT(*) FROM users WHERE DATE(created_at)=CURDATE()")->fetchColumn(),
];

$recentOrders = $db->query("
    SELECT o.*, u.name as user_name
    FROM orders o
    LEFT JOIN users u ON o.user_id=u.id
    ORDER BY o.created_at DESC LIMIT 8
")->fetchAll();

$lowStock = $db->query("
    SELECT * FROM products WHERE stock <= 5 AND is_active=1 ORDER BY stock ASC LIMIT 6
")->fetchAll();

$topProducts = $db->query("
    SELECT p.name, p.image, COALESCE(SUM(oi.quantity),0) as sold, COALESCE(SUM(oi.total),0) as revenue
    FROM products p
    LEFT JOIN order_items oi ON p.id=oi.product_id
    GROUP BY p.id, p.name, p.image
    ORDER BY sold DESC LIMIT 5
")->fetchAll();

$statusColors = [
    'pending'   =>'#fef3c7;color:#92400e',
    'processing'=>'#dbeafe;color:#1e40af',
    'shipped'   =>'#ede9fe;color:#5b21b6',
    'delivered' =>'#d1fae5;color:#065f46',
    'cancelled' =>'#fee2e2;color:#991b1b',
    'refunded'  =>'#f3f4f6;color:#374151',
];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — ShopNest Admin</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="icon" type="image/png" href="images/logo.png">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--accent:#e63946;--border:#e5e7eb;--muted:#6b7280;--primary:#1a1a2e}
body{font-family:'DM Sans',sans-serif;background:#f8f9fa;display:flex;min-height:100vh;color:#111}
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
.content{padding:28px}
.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:28px}
.kpi{background:#fff;border:1px solid var(--border);border-radius:14px;padding:22px 24px;position:relative;overflow:hidden;text-decoration:none;display:block;transition:transform .2s,box-shadow .2s}
.kpi:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(0,0,0,.08)}
.kpi::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--c,var(--accent))}
.kpi-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.95rem;margin-bottom:14px}
.kpi-val{font-size:1.7rem;font-weight:800;line-height:1;color:#111}
.kpi-lbl{font-size:.78rem;color:var(--muted);margin-top:4px;font-weight:500}
.kpi-sub{font-size:.72rem;color:#16a34a;margin-top:6px;font-weight:600}
.grid-2{display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:20px}
.card{background:#fff;border:1px solid var(--border);border-radius:14px;overflow:hidden}
.card-header{padding:18px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.card-header h3{font-size:.9rem;font-weight:700}
.card-body{padding:20px 24px}
table{width:100%;border-collapse:collapse}
th{padding:10px 16px;text-align:left;font-size:.7rem;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:700}
td{padding:12px 16px;border-bottom:1px solid var(--border);font-size:.855rem;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fafafa}
.badge{padding:3px 10px;border-radius:50px;font-size:.7rem;font-weight:700;display:inline-block}
.btn{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:8px;font-size:.8rem;font-weight:600;text-decoration:none;border:1.5px solid var(--border);color:#374151;background:#fff;transition:all .2s;cursor:pointer;font-family:inherit}
.btn:hover{border-color:var(--accent);color:var(--accent)}
.btn-primary{background:var(--accent);color:#fff;border-color:var(--accent)}
.btn-primary:hover{background:#c1121f;color:#fff}
.product-thumb{width:40px;height:40px;object-fit:cover;border-radius:6px;border:1px solid var(--border);background:#f9fafb;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0}
.product-thumb img{width:100%;height:100%;object-fit:cover;border-radius:5px}
.low-stock-item{display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border)}
.low-stock-item:last-child{border-bottom:none}
.analytics-link{display:flex;align-items:center;gap:12px;padding:14px 20px;background:linear-gradient(135deg,#1a1a2e,#16213e);color:#fff;border-radius:12px;text-decoration:none;margin-bottom:20px;transition:transform .2s}
.analytics-link:hover{transform:translateY(-2px);color:#fff}
@media(max-width:900px){.grid-2{grid-template-columns:1fr}}
</style></head><body>

<aside class="sidebar">
  <a href="index.php" class="s-logo">Shop<span>Nest</span><small>Admin Panel</small></a>
  <nav class="s-nav">
    <div class="s-sec">Main</div>
    <a href="index.php"      class="s-link active"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
    <a href="analytics.php"  class="s-link"><i class="fa fa-chart-line"></i> Analytics</a>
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
    <div>
      <div style="font-size:1.1rem;font-weight:700;">Dashboard</div>
      <div style="font-size:.8rem;color:var(--muted);"><?= date('l, F j, Y') ?></div>
    </div>
    <div style="display:flex;gap:10px;">
      <a href="products.php?action=add" class="btn btn-primary"><i class="fa fa-plus"></i> Add Product</a>
      <a href="analytics.php" class="btn"><i class="fa fa-chart-line"></i> Analytics</a>
    </div>
  </div>

  <div class="content">

    <!-- Analytics Quick Link -->
    <a href="analytics.php" class="analytics-link">
      <div style="width:44px;height:44px;background:rgba(255,255,255,.1);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;">📊</div>
      <div>
        <div style="font-weight:700;font-size:.95rem;">View Full Analytics</div>
        <div style="font-size:.78rem;color:rgba(255,255,255,.6);">Revenue charts, top products, user growth</div>
      </div>
      <i class="fa fa-arrow-right" style="margin-left:auto;opacity:.6;"></i>
    </a>

    <!-- KPIs -->
    <div class="kpi-grid">
      <a href="orders.php" class="kpi" style="--c:#e63946;">
        <div class="kpi-icon" style="background:#fee2e2;color:#e63946;"><i class="fa fa-box"></i></div>
        <div class="kpi-val"><?= number_format($stats['orders']) ?></div>
        <div class="kpi-lbl">Total Orders</div>
        <div class="kpi-sub">+<?= $stats['today'] ?> today</div>
      </a>
      <a href="analytics.php" class="kpi" style="--c:#16a34a;">
        <div class="kpi-icon" style="background:#dcfce7;color:#16a34a;"><i class="fa fa-dollar-sign"></i></div>
        <div class="kpi-val"><?= CURRENCY.number_format($stats['revenue'],0) ?></div>
        <div class="kpi-lbl">Total Revenue (Paid)</div>
      </a>
      <a href="products.php" class="kpi" style="--c:#2563eb;">
        <div class="kpi-icon" style="background:#dbeafe;color:#2563eb;"><i class="fa fa-tag"></i></div>
        <div class="kpi-val"><?= $stats['products'] ?></div>
        <div class="kpi-lbl">Active Products</div>
      </a>
      <a href="users.php" class="kpi" style="--c:#7c3aed;">
        <div class="kpi-icon" style="background:#ede9fe;color:#7c3aed;"><i class="fa fa-users"></i></div>
        <div class="kpi-val"><?= $stats['users'] ?></div>
        <div class="kpi-lbl">Customers</div>
        <div class="kpi-sub">+<?= $stats['new_users'] ?> today</div>
      </a>
    </div>

    <!-- Recent Orders + Low Stock -->
    <div class="grid-2">

      <!-- Recent Orders -->
      <div class="card">
        <div class="card-header">
          <h3>📦 Recent Orders</h3>
          <a href="orders.php" class="btn">View All →</a>
        </div>
        <table>
          <thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($recentOrders as $o): ?>
          <tr>
            <td style="font-weight:700;font-size:.8rem;"><?= sanitize($o['order_number']) ?></td>
            <td style="font-size:.84rem;"><?= sanitize($o['user_name'] ?? 'Guest') ?></td>
            <td style="font-weight:700;"><?= formatPrice($o['total']) ?></td>
            <td><span class="badge" style="background:<?= $statusColors[$o['status']] ?? '#f3f4f6;color:#374151' ?>"><?= ucfirst($o['status']) ?></span></td>
            <td><a href="orders.php?view=<?= $o['id'] ?>" class="btn" style="padding:4px 10px;font-size:.75rem;"><i class="fa fa-eye"></i></a></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$recentOrders): ?>
            <tr><td colspan="5" style="text-align:center;padding:32px;color:var(--muted);">No orders yet</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Right Column -->
      <div>
        <!-- Low Stock -->
        <div class="card" style="margin-bottom:20px;">
          <div class="card-header">
            <h3>⚠️ Low Stock</h3>
            <a href="products.php" class="btn">Manage →</a>
          </div>
          <div class="card-body" style="padding:16px 20px;">
            <?php foreach ($lowStock as $p): ?>
            <div class="low-stock-item">
              <div style="font-size:.855rem;font-weight:500;"><?= sanitize($p['name']) ?></div>
              <span style="font-weight:800;font-size:.875rem;color:<?= $p['stock']==0?'#dc2626':($p['stock']<=3?'#d97706':'#f59e0b') ?>;">
                <?= $p['stock'] == 0 ? 'Out' : $p['stock'].' left' ?>
              </span>
            </div>
            <?php endforeach; ?>
            <?php if (!$lowStock): ?>
              <div style="text-align:center;padding:20px;color:var(--muted);font-size:.855rem;">✅ All products well stocked</div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Top Products -->
        <div class="card">
          <div class="card-header">
            <h3>🏆 Top Products</h3>
          </div>
          <div class="card-body" style="padding:16px 20px;">
            <?php foreach ($topProducts as $i => $p): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:8px 0;border-bottom:1px solid var(--border);">
              <span style="font-size:.75rem;font-weight:800;color:var(--muted);width:16px;"><?= $i+1 ?></span>
              <div class="product-thumb">
                <?php if ($p['image']): ?><img src="<?= SITE_URL ?>/images/<?= sanitize($p['image']) ?>"><?php else: ?>🛍️<?php endif; ?>
              </div>
              <div style="flex:1;min-width:0;">
                <div style="font-size:.82rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= sanitize($p['name']) ?></div>
                <div style="font-size:.75rem;color:var(--muted);"><?= $p['sold'] ?> sold</div>
              </div>
              <div style="font-size:.82rem;font-weight:700;color:#16a34a;"><?= formatPrice($p['revenue']) ?></div>
            </div>
            <?php endforeach; ?>
            <?php if (!$topProducts): ?>
              <div style="text-align:center;padding:20px;color:var(--muted);font-size:.855rem;">No sales data yet</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>
<?php if ($waNotify): ?>
<script>
  const msg = encodeURIComponent(
    '🛒 New Order — ShopNest\n\n' +
    'Order: <?= sanitize($waNotify['order_number']) ?>\n' +
    'Customer: <?= sanitize($waNotify['name']) ?>\n' +
    'Total: $<?= number_format($waNotify['total'], 2) ?>\n' +
    'Items: <?= $waNotify['items'] ?>\n\n' +
    'View: http://localhost/htdocs1/New folder/ecommerce3/admin/orders.php'
  );
  // order to  WhatsApp number
  window.open('https://wa.me/201559779789?text=' + msg, '_blank');
</script>
<?php endif; ?>
</body></html>
