<?php
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();

if (isset($_GET['approve'])) { $db->prepare("UPDATE reviews SET is_approved=1 WHERE id=?")->execute([(int)$_GET['approve']]); header('Location: reviews.php'); exit; }
if (isset($_GET['delete'])) { $db->prepare("DELETE FROM reviews WHERE id=?")->execute([(int)$_GET['delete']]); header('Location: reviews.php'); exit; }

$reviews = $db->query("SELECT r.*, p.name as product_name FROM reviews r LEFT JOIN products p ON r.product_id=p.id ORDER BY r.is_approved ASC, r.created_at DESC")->fetchAll();
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Reviews — Admin</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="icon" type="image/png" href="images/logo.png">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--primary:#1a1a2e;--accent:#e63946;--border:#e5e7eb;--muted:#6b7280;--font:'DM Sans',sans-serif}
body{font-family:var(--font);background:#f8f9fa;display:flex;min-height:100vh}
.admin-sidebar{width:240px;background:var(--primary);position:fixed;top:0;left:0;bottom:0;overflow-y:auto}
.sidebar-logo{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.1)}
.sidebar-logo a{font-size:1.3rem;font-weight:800;color:#fff;text-decoration:none}
.sidebar-logo a span{color:#e63946}
.sidebar-nav{padding:16px 12px}
.sidebar-link{display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:8px;color:rgba(255,255,255,.7);font-size:.875rem;font-weight:500;text-decoration:none;transition:all .2s;margin-bottom:2px}
.sidebar-link:hover,.sidebar-link.active{background:rgba(255,255,255,.1);color:#fff}
.sidebar-link.active{background:var(--accent)}
.sidebar-link i{width:18px;text-align:center}
.admin-main{margin-left:240px;flex:1}
.topbar{background:#fff;border-bottom:1px solid var(--border);padding:16px 28px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50}
.topbar h2{font-size:1.1rem;font-weight:700}
.content{padding:28px}
.card{background:#fff;border:1px solid var(--border);border-radius:12px;overflow:hidden;margin-bottom:20px}
table{width:100%;border-collapse:collapse}
th{padding:12px 16px;text-align:left;font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:700}
td{padding:13px 16px;border-bottom:1px solid var(--border);font-size:.875rem;vertical-align:middle}
tr:last-child td{border-bottom:none}
.btn{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;font-weight:600;font-size:.75rem;cursor:pointer;border:1.5px solid transparent;transition:all .2s;font-family:var(--font);text-decoration:none}
.btn-success{background:#16a34a;color:#fff;border-color:#16a34a}
.btn-danger{background:#ef4444;color:#fff;border-color:#ef4444}
.btn-outline{border-color:var(--border);color:#374151;background:#fff}
</style></head><body>
<aside class="admin-sidebar">
  <div class="sidebar-logo"><a href="index.php">Shop<span>Nest</span></a></div>
  <nav class="sidebar-nav">
    <a href="index.php" class="sidebar-link"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
    <a href="orders.php" class="sidebar-link"><i class="fa fa-box"></i> Orders</a>
    <a href="products.php" class="sidebar-link"><i class="fa fa-tag"></i> Products</a>
    <a href="categories.php" class="sidebar-link"><i class="fa fa-th-large"></i> Categories</a>
    <a href="users.php" class="sidebar-link"><i class="fa fa-users"></i> Users</a>
    <a href="reviews.php" class="sidebar-link active"><i class="fa fa-star"></i> Reviews</a>
    <a href="coupons.php" class="sidebar-link"><i class="fa fa-percent"></i> Coupons</a>
  </nav>
</aside>
<div class="admin-main">
  <div class="topbar"><h2><i class="fa fa-star" style="color:var(--accent);margin-right:8px;"></i>Reviews (<?= count($reviews) ?>)</h2></div>
  <div class="content">
    <div class="card">
      <table>
        <thead><tr><th>Reviewer</th><th>Product</th><th>Rating</th><th>Review</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($reviews as $r): ?>
        <tr>
          <td>
            <strong style="font-size:.875rem;"><?= sanitize($r['name']??'Anonymous') ?></strong>
            <?php if($r['email']): ?><br><small style="color:var(--muted);"><?= sanitize($r['email']) ?></small><?php endif; ?>
          </td>
          <td style="font-size:.85rem;"><?= sanitize($r['product_name']??'—') ?></td>
          <td><span style="color:#fbbf24;">{'★'.str_repeat('★', $r['rating'])}</span> <?= $r['rating'] ?>/5</td>
          <td>
            <?php if($r['title']): ?><strong style="font-size:.85rem;"><?= sanitize($r['title']) ?></strong><br><?php endif; ?>
            <span style="font-size:.8rem;color:var(--muted);"><?= sanitize(substr($r['body'],0,100)).(strlen($r['body'])>100?'…':'') ?></span>
          </td>
          <td style="font-size:.8rem;color:var(--muted);"><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
          <td><?= $r['is_approved']?'<span style="color:#16a34a;font-weight:700;font-size:.8rem;">✓ Approved</span>':'<span style="color:#f59e0b;font-weight:700;font-size:.8rem;">Pending</span>' ?></td>
          <td>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <?php if(!$r['is_approved']): ?><a href="reviews.php?approve=<?= $r['id'] ?>" class="btn btn-success"><i class="fa fa-check"></i> Approve</a><?php endif; ?>
              <a href="reviews.php?delete=<?= $r['id'] ?>" class="btn btn-danger" onclick="return confirm('Delete this review?')"><i class="fa fa-trash"></i></a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body></html>
