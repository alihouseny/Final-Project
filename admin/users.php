<?php
/**
 * admin/users.php
 * FIXED: Removed broken alias 'u' that caused "Unknown table ecommerce_db.u"
 * Now uses fully qualified column names in subqueries
 */
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();

// ── Search / Filter ───────────────────────────────
$search = trim($_GET['s'] ?? '');
$role   = $_GET['role'] ?? '';

$where  = [];
$params = [];

if ($search) {
    $where[]  = '(users.name LIKE ? OR users.email LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($role) {
    $where[]  = 'users.role = ?';
    $params[] = $role;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// FIXED: Use full table names in subqueries, no broken aliases
$stmt = $db->prepare("
    SELECT
        users.id,
        users.name,
        users.email,
        users.phone,
        users.city,
        users.country,
        users.role,
        users.email_verified,
        users.created_at,
        (SELECT COUNT(*) FROM orders WHERE orders.user_id = users.id) AS order_count,
        (SELECT COALESCE(SUM(orders2.total), 0) FROM orders AS orders2 WHERE orders2.user_id = users.id AND orders2.payment_status = 'paid') AS total_spent
    FROM users
    $whereSQL
    ORDER BY users.created_at DESC
");
$stmt->execute($params);
$users = $stmt->fetchAll();

// Stats
$totalUsers    = $db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$totalAdmins   = $db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$newThisMonth  = $db->query("SELECT COUNT(*) FROM users WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><title>Users — ShopNest Admin</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="icon" type="image/png" href="images/logo.png">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--accent:#e63946;--border:#e5e7eb;--muted:#6b7280;--primary:#1a1a2e}
body{font-family:'DM Sans',sans-serif;background:#f8f9fa;display:flex;min-height:100vh}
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
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:24px}
.stat{background:#fff;border:1px solid var(--border);border-radius:12px;padding:20px 24px}
.stat-num{font-size:1.8rem;font-weight:800}
.stat-lbl{font-size:.8rem;color:var(--muted);margin-top:2px}
.card{background:#fff;border:1px solid var(--border);border-radius:12px;overflow:hidden}
table{width:100%;border-collapse:collapse}
th{padding:12px 16px;text-align:left;font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:700}
td{padding:13px 16px;border-bottom:1px solid var(--border);font-size:.875rem;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fafafa}
.avatar{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:.875rem;flex-shrink:0}
.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;font-size:.875rem;font-weight:600;cursor:pointer;border:1.5px solid var(--border);text-decoration:none;transition:all .2s;background:#fff;color:#374151;font-family:inherit}
.btn:hover{border-color:var(--accent);color:var(--accent)}
.btn-sm{padding:5px 10px;font-size:.78rem}
.form-control{padding:9px 13px;border:1.5px solid var(--border);border-radius:8px;font-size:.875rem;font-family:inherit;outline:none}
.form-control:focus{border-color:var(--accent)}
</style></head><body>

<aside class="sidebar">
  <a href="index.php" class="s-logo">Shop<span>Nest</span><small>Admin Panel</small></a>
  <nav class="s-nav">
    <div class="s-sec">Main</div>
    <a href="index.php"      class="s-link"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
    <a href="orders.php"     class="s-link"><i class="fa fa-box"></i> Orders</a>
    <div class="s-sec">Catalog</div>
    <a href="products.php"   class="s-link"><i class="fa fa-tag"></i> Products</a>
    <a href="categories.php" class="s-link"><i class="fa fa-th-large"></i> Categories</a>
    <div class="s-sec">Customers</div>
    <a href="users.php"      class="s-link active"><i class="fa fa-users"></i> Users</a>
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
    <h2 style="font-size:1.1rem;font-weight:700;"><i class="fa fa-users" style="color:var(--accent);margin-right:8px;"></i>Users (<?= count($users) ?>)</h2>
  </div>
  <div class="content">

    <!-- Stats -->
    <div class="stats">
      <div class="stat">
        <div class="stat-num"><?= $totalUsers ?></div>
        <div class="stat-lbl">Total Customers</div>
      </div>
      <div class="stat">
        <div class="stat-num" style="color:#e63946;"><?= $totalAdmins ?></div>
        <div class="stat-lbl">Admins</div>
      </div>
      <div class="stat">
        <div class="stat-num" style="color:#16a34a;"><?= $newThisMonth ?></div>
        <div class="stat-lbl">Joined This Month</div>
      </div>
    </div>

    <!-- Filters -->
    <form method="get" style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;">
      <input type="text" name="s" class="form-control" placeholder="Search name or email…" value="<?= sanitize($search) ?>" style="flex:1;min-width:200px;max-width:300px;">
      <select name="role" class="form-control" onchange="this.form.submit()" style="max-width:160px;">
        <option value="">All Roles</option>
        <option value="customer" <?= $role==='customer'?'selected':'' ?>>Customers</option>
        <option value="admin"    <?= $role==='admin'   ?'selected':'' ?>>Admins</option>
      </select>
      <button type="submit" class="btn">🔍 Search</button>
      <?php if($search||$role): ?><a href="users.php" class="btn">✕ Clear</a><?php endif; ?>
    </form>

    <!-- Table -->
    <div class="card">
      <table>
        <thead>
          <tr><th>User</th><th>Email</th><th>Role</th><th>Orders</th><th>Spent</th><th>Joined</th><th>Verified</th></tr>
        </thead>
        <tbody>
        <?php
        $palette = ['#e63946','#2563eb','#16a34a','#7c3aed','#f59e0b','#0891b2','#db2777'];
        foreach ($users as $u):
            $color = $palette[abs(crc32($u['name'] ?? '')) % count($palette)];
        ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:10px;">
              <div class="avatar" style="background:<?= $color ?>;"><?= strtoupper(substr($u['name'] ?? '?', 0, 1)) ?></div>
              <strong><?= sanitize($u['name']) ?></strong>
            </div>
          </td>
          <td style="color:var(--muted);font-size:.83rem;"><?= sanitize($u['email']) ?></td>
          <td>
            <span style="padding:3px 10px;border-radius:50px;font-size:.72rem;font-weight:700;background:<?= $u['role']==='admin'?'#fee2e2':'#f3f4f6' ?>;color:<?= $u['role']==='admin'?'#991b1b':'#374151' ?>;">
              <?= ucfirst($u['role']) ?>
            </span>
          </td>
          <td style="font-weight:600;"><?= $u['order_count'] ?></td>
          <td style="font-weight:700;color:<?= $u['total_spent']>0?'#16a34a':'var(--muted)' ?>;">
            <?= formatPrice($u['total_spent']) ?>
          </td>
          <td style="font-size:.8rem;color:var(--muted);"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
          <td>
            <?php if($u['email_verified']): ?>
              <span style="color:#16a34a;font-size:.82rem;font-weight:600;">✓ Verified</span>
            <?php else: ?>
              <span style="color:var(--muted);font-size:.82rem;">Pending</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?>
          <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--muted);">No users found</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>
</body></html>
