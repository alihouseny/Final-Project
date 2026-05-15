<?php
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();

if ($_POST && isset($_POST['save_coupon'])) {
    $id = (int)($_POST['id']??0);
    $data = [strtoupper(sanitize($_POST['code'])), $_POST['type'], (float)$_POST['value'], (float)($_POST['min_order']??0), !empty($_POST['max_uses'])?(int)$_POST['max_uses']:null, !empty($_POST['expires_at'])?$_POST['expires_at']:null, !empty($_POST['is_active'])?1:0];
    if ($id) $db->prepare("UPDATE coupons SET code=?,type=?,value=?,min_order=?,max_uses=?,expires_at=?,is_active=? WHERE id=?")->execute([...$data,$id]);
    else $db->prepare("INSERT INTO coupons (code,type,value,min_order,max_uses,expires_at,is_active) VALUES (?,?,?,?,?,?,?)")->execute($data);
    header('Location: coupons.php?msg=saved'); exit;
}
if (isset($_GET['delete'])) { $db->prepare("DELETE FROM coupons WHERE id=?")->execute([(int)$_GET['delete']]); header('Location: coupons.php'); exit; }

$coupons = $db->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();
$msg = $_GET['msg']??'';
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Coupons — Admin</title>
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
.content{padding:28px;display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start}
.card{background:#fff;border:1px solid var(--border);border-radius:12px;overflow:hidden}
.card-header{padding:18px 24px;border-bottom:1px solid var(--border);font-weight:700;font-size:.95rem}
.card-body{padding:24px}
table{width:100%;border-collapse:collapse}
th{padding:12px 16px;text-align:left;font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:700}
td{padding:13px 16px;border-bottom:1px solid var(--border);font-size:.875rem;vertical-align:middle}
tr:last-child td{border-bottom:none}
.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;font-weight:600;font-size:.8rem;cursor:pointer;border:1.5px solid transparent;transition:all .2s;font-family:var(--font);text-decoration:none}
.btn-sm{padding:6px 12px;font-size:.75rem}
.btn-primary{background:var(--accent);color:#fff;border-color:var(--accent)}
.btn-danger{background:#ef4444;color:#fff;border-color:#ef4444}
.btn-outline{border-color:var(--border);color:#374151;background:#fff}
.form-group{margin-bottom:16px}
.form-label{display:block;font-size:.8rem;font-weight:600;margin-bottom:6px}
.form-control{width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px;font-family:var(--font);font-size:.875rem;outline:none}
.form-control:focus{border-color:var(--accent)}
select.form-control{appearance:none}
.flash-success{background:#d1fae5;color:#065f46;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:.875rem}
</style></head><body>
<aside class="admin-sidebar">
  <div class="sidebar-logo"><a href="index.php">Shop<span>Nest</span></a></div>
  <nav class="sidebar-nav">
    <a href="index.php" class="sidebar-link"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
    <a href="orders.php" class="sidebar-link"><i class="fa fa-box"></i> Orders</a>
    <a href="products.php" class="sidebar-link"><i class="fa fa-tag"></i> Products</a>
    <a href="categories.php" class="sidebar-link"><i class="fa fa-th-large"></i> Categories</a>
    <a href="users.php" class="sidebar-link"><i class="fa fa-users"></i> Users</a>
    <a href="reviews.php" class="sidebar-link"><i class="fa fa-star"></i> Reviews</a>
    <a href="coupons.php" class="sidebar-link active"><i class="fa fa-percent"></i> Coupons</a>
  </nav>
</aside>
<div class="admin-main">
  <div class="topbar"><h2><i class="fa fa-percent" style="color:var(--accent);margin-right:8px;"></i>Coupons</h2></div>
  <div class="content">
    <!-- List -->
    <div>
      <?php if($msg==='saved'): ?><div class="flash-success">✓ Coupon saved!</div><?php endif; ?>
      <div class="card">
        <table>
          <thead><tr><th>Code</th><th>Type</th><th>Value</th><th>Min Order</th><th>Used</th><th>Expires</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($coupons as $c): ?>
          <tr>
            <td style="font-weight:800;font-family:monospace;font-size:.95rem;letter-spacing:.05em;"><?= sanitize($c['code']) ?></td>
            <td><span style="padding:3px 10px;border-radius:50px;font-size:.72rem;font-weight:700;background:<?= $c['type']==='percent'?'#dbeafe|#1e40af':'#d1fae5|#065f46' ?>;"><?= $c['type']==='percent'?'%  Percent':'$ Fixed' ?></span></td>
            <td style="font-weight:700;"><?= $c['type']==='percent'?$c['value'].'%':formatPrice($c['value']) ?></td>
            <td><?= formatPrice($c['min_order']) ?></td>
            <td><?= $c['used_count'] ?><?= $c['max_uses']?'/'.$c['max_uses']:'' ?></td>
            <td style="font-size:.8rem;"><?= $c['expires_at']?date('M d, Y',strtotime($c['expires_at'])):'No limit' ?></td>
            <td><span style="font-size:.8rem;font-weight:700;color:<?= $c['is_active']?'#16a34a':'#ef4444' ?>;"><?= $c['is_active']?'Active':'Inactive' ?></span></td>
            <td><a href="coupons.php?delete=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete coupon?')"><i class="fa fa-trash"></i></a></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Add Form -->
    <div class="card">
      <div class="card-header">+ New Coupon</div>
      <div class="card-body">
        <form method="post">
          <div class="form-group">
            <label class="form-label">Coupon Code *</label>
            <input type="text" name="code" class="form-control" placeholder="e.g. SUMMER20" required style="text-transform:uppercase;">
          </div>
          <div class="form-group">
            <label class="form-label">Type</label>
            <select name="type" class="form-control">
              <option value="percent">Percent (%)</option>
              <option value="fixed">Fixed Amount ($)</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Value *</label>
            <input type="number" name="value" class="form-control" step="0.01" placeholder="e.g. 10 for 10% or $10" required>
          </div>
          <div class="form-group">
            <label class="form-label">Minimum Order ($)</label>
            <input type="number" name="min_order" class="form-control" step="0.01" placeholder="0">
          </div>
          <div class="form-group">
            <label class="form-label">Max Uses (blank = unlimited)</label>
            <input type="number" name="max_uses" class="form-control" placeholder="e.g. 100">
          </div>
          <div class="form-group">
            <label class="form-label">Expiry Date (blank = no expiry)</label>
            <input type="date" name="expires_at" class="form-control">
          </div>
          <div class="form-group">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
              <input type="checkbox" name="is_active" value="1" checked> Active
            </label>
          </div>
          <button type="submit" name="save_coupon" class="btn btn-primary" style="width:100%;justify-content:center;"><i class="fa fa-plus"></i> Create Coupon</button>
        </form>
      </div>
    </div>
  </div>
</div>
</body></html>
