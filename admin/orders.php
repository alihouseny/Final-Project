<?php
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();

// Update order status via AJAX
if ($_POST && isset($_POST['update_status'])) {
    $oid      = (int)$_POST['order_id'];
    $status   = $_POST['status'];
    $payStatus= $_POST['payment_status'];
    $allowed  = ['pending','processing','shipped','delivered','cancelled','refunded'];
    if (in_array($status, $allowed)) {
        $db->prepare("UPDATE orders SET status=?, payment_status=? WHERE id=?")->execute([$status,$payStatus,$oid]);
        echo json_encode(['success'=>true]); exit;
    }
}

// Single order detail view
$viewId = (int)($_GET['view'] ?? 0);
if ($viewId) {
    $order = $db->prepare("
        SELECT o.*,
               u.name as user_name,
               u.email as user_email,
               u.phone as user_phone
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = ?
    ");
    $order->execute([$viewId]);
    $order = $order->fetch();

    if ($order) {
        $items = $db->prepare("
            SELECT oi.*, p.image, p.slug
            FROM order_items oi
            LEFT JOIN products p ON p.id = oi.product_id
            WHERE oi.order_id = ?
        ");
        $items->execute([$viewId]);
        $items = $items->fetchAll();
    }
}

// List filters
$search       = trim($_GET['s'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$page         = max(1,(int)($_GET['page']??1));
$perPage      = 20;
$offset       = ($page-1)*$perPage;

$where  = ['1=1']; $params = [];
if ($search)       { $where[]='(o.order_number LIKE ? OR u.name LIKE ? OR o.shipping_email LIKE ?)'; $params=array_merge($params,["%$search%","%$search%","%$search%"]); }
if ($statusFilter) { $where[]='o.status=?'; $params[]=$statusFilter; }
$whereStr = implode(' AND ',$where);

$ordersStmt = $db->prepare("SELECT o.*, u.name as user_name FROM orders o LEFT JOIN users u ON o.user_id=u.id WHERE $whereStr ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset");
$ordersStmt->execute($params);
$orders = $ordersStmt->fetchAll();

$totalStmt = $db->prepare("SELECT COUNT(*) FROM orders o LEFT JOIN users u ON o.user_id=u.id WHERE $whereStr");
$totalStmt->execute($params);
$total      = $totalStmt->fetchColumn();
$totalPages = ceil($total/$perPage);

$statusColors = [
    'pending'   =>'background:#fef3c7;color:#92400e',
    'processing'=>'background:#dbeafe;color:#1e40af',
    'shipped'   =>'background:#ede9fe;color:#5b21b6',
    'delivered' =>'background:#d1fae5;color:#065f46',
    'cancelled' =>'background:#fee2e2;color:#991b1b',
    'refunded'  =>'background:#f3f4f6;color:#374151',
];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Orders — ShopNest Admin</title>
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
.topbar h2{font-size:1.1rem;font-weight:700}
.content{padding:28px}
.card{background:#fff;border:1px solid var(--border);border-radius:12px;overflow:hidden;margin-bottom:20px}
table{width:100%;border-collapse:collapse}
th{padding:12px 16px;text-align:left;font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:700}
td{padding:13px 16px;border-bottom:1px solid var(--border);font-size:.875rem;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fafafa}
.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;font-size:.875rem;font-weight:600;cursor:pointer;border:1.5px solid var(--border);text-decoration:none;transition:all .2s;background:#fff;color:#374151;font-family:inherit}
.btn:hover{border-color:var(--accent);color:var(--accent)}
.btn-primary{background:var(--accent);color:#fff;border-color:var(--accent)}
.btn-primary:hover{background:#c1121f;color:#fff}
.btn-sm{padding:5px 10px;font-size:.78rem}
.form-control{padding:9px 14px;border:1.5px solid var(--border);border-radius:8px;font-size:.875rem;font-family:inherit;outline:none;transition:border-color .2s}
.form-control:focus{border-color:var(--accent)}
.badge{padding:3px 10px;border-radius:50px;font-size:.72rem;font-weight:700;display:inline-block}
/* Order Detail */
.order-detail{display:grid;grid-template-columns:1fr 340px;gap:20px}
.detail-section{background:#fff;border:1px solid var(--border);border-radius:12px;padding:24px;margin-bottom:16px}
.detail-section h4{font-size:.875rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid var(--border)}
.info-row{display:flex;justify-content:space-between;padding:6px 0;font-size:.875rem}
.info-row span:first-child{color:var(--muted)}
.info-row span:last-child{font-weight:500}
.order-item{display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid var(--border)}
.order-item:last-child{border-bottom:none}
.order-item-img{width:56px;height:56px;border-radius:8px;object-fit:cover;border:1px solid var(--border);background:#f9fafb;display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0}
.order-item-img img{width:100%;height:100%;object-fit:cover;border-radius:7px}
.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center}
.modal.open{display:flex}
.modal-box{background:#fff;border-radius:16px;padding:28px;width:440px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.2)}
.pagination{display:flex;gap:6px;justify-content:center;margin-top:20px;flex-wrap:wrap}
.page-btn{width:36px;height:36px;display:flex;align-items:center;justify-content:center;border:1.5px solid var(--border);border-radius:8px;font-size:.8rem;font-weight:600;text-decoration:none;color:var(--muted);transition:all .2s}
.page-btn.active,.page-btn:hover{background:var(--accent);border-color:var(--accent);color:#fff}
@media(max-width:900px){.order-detail{grid-template-columns:1fr}}
</style>
</head><body>

<aside class="sidebar">
  <a href="index.php" class="s-logo">Shop<span>Nest</span><small>Admin Panel</small></a>
  <nav class="s-nav">
    <div class="s-sec">Main</div>
    <a href="index.php"      class="s-link"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
    <a href="analytics.php"  class="s-link"><i class="fa fa-chart-line"></i> Analytics</a>
    <a href="orders.php"     class="s-link active"><i class="fa fa-box"></i> Orders</a>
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
    <?php if ($viewId && $order): ?>
      <div style="display:flex;align-items:center;gap:12px;">
        <a href="orders.php" class="btn btn-sm"><i class="fa fa-arrow-left"></i> Back</a>
        <h2>Order #<?= sanitize($order['order_number']) ?></h2>
      </div>
      <div style="display:flex;gap:8px;">
        <span class="badge" style="<?= $statusColors[$order['status']] ?? '' ?>"><?= ucfirst($order['status']) ?></span>
        <button class="btn btn-primary btn-sm" onclick="document.getElementById('statusModal').classList.add('open')">
          <i class="fa fa-edit"></i> Update Status
        </button>
      </div>
    <?php else: ?>
      <h2><i class="fa fa-box" style="color:var(--accent);margin-right:8px;"></i>Orders (<?= $total ?>)</h2>
    <?php endif; ?>
  </div>

  <div class="content">

  <?php if ($viewId && $order): ?>
  <!-- ══ ORDER DETAIL VIEW ══ -->
  <div class="order-detail">
    <!-- Left Column -->
    <div>
      <!-- Items -->
      <div class="detail-section">
        <h4>🛍️ Ordered Items</h4>
        <?php foreach ($items as $item): ?>
        <div class="order-item">
          <div class="order-item-img">
            <?php if ($item['image']): ?>
              <img src="<?= SITE_URL ?>/images/<?= sanitize($item['image']) ?>" alt="">
            <?php else: ?> 🛍️ <?php endif; ?>
          </div>
          <div style="flex:1">
            <div style="font-weight:600;font-size:.9rem;"><?= sanitize($item['product_name']) ?></div>
            <div style="font-size:.8rem;color:var(--muted);margin-top:4px;">
              Qty: <strong><?= $item['quantity'] ?></strong> ×
              <?= formatPrice($item['price']) ?>
            </div>
          </div>
          <div style="font-weight:700;color:#e63946;"><?= formatPrice($item['total']) ?></div>
        </div>
        <?php endforeach; ?>

        <!-- Totals -->
        <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border);">
          <div class="info-row"><span>Subtotal</span><span><?= formatPrice($order['subtotal']) ?></span></div>
          <?php if ($order['discount'] > 0): ?>
          <div class="info-row" style="color:#16a34a"><span>Discount</span><span>−<?= formatPrice($order['discount']) ?></span></div>
          <?php endif; ?>
          <div class="info-row"><span>Shipping</span><span><?= $order['shipping_cost']==0?'<span style="color:#16a34a">Free</span>':formatPrice($order['shipping_cost']) ?></span></div>
          <div class="info-row"><span>Tax</span><span><?= formatPrice($order['tax']) ?></span></div>
          <div class="info-row" style="font-size:1rem;font-weight:800;border-top:2px solid var(--border);padding-top:10px;margin-top:6px;">
            <span>Total</span><span style="color:#e63946;"><?= formatPrice($order['total']) ?></span>
          </div>
        </div>
      </div>

      <!-- Notes -->
      <?php if (!empty($order['notes'])): ?>
      <div class="detail-section">
        <h4>📝 Customer Notes</h4>
        <p style="font-size:.875rem;color:#374151;"><?= sanitize($order['notes']) ?></p>
      </div>
      <?php endif; ?>
    </div>

    <!-- Right Column -->
    <div>
      <!-- Customer Info -->
      <div class="detail-section">
        <h4>👤 Customer</h4>
        <div class="info-row"><span>Name</span><span><?= sanitize($order['shipping_name'] ?? $order['user_name'] ?? 'Guest') ?></span></div>
        <div class="info-row"><span>Email</span><span><?= sanitize($order['shipping_email'] ?? $order['user_email'] ?? '—') ?></span></div>
        <div class="info-row"><span>Phone</span><span><?= sanitize($order['shipping_phone'] ?? $order['user_phone'] ?? '—') ?></span></div>
        <?php if ($order['user_id']): ?>
        <div style="margin-top:12px;">
          <a href="users.php?id=<?= $order['user_id'] ?>" class="btn btn-sm" style="width:100%;justify-content:center;">
            <i class="fa fa-user"></i> View Customer Profile
          </a>
        </div>
        <?php endif; ?>
      </div>

      <!-- Shipping Address -->
      <div class="detail-section">
        <h4>📦 Shipping Address</h4>
        <div style="font-size:.875rem;line-height:1.8;color:#374151;">
          <strong><?= sanitize($order['shipping_name'] ?? '') ?></strong><br>
          <?= sanitize($order['shipping_address'] ?? '') ?><br>
          <?= sanitize($order['shipping_city'] ?? '') ?><?= $order['shipping_country'] ? ', '.sanitize($order['shipping_country']) : '' ?>
        </div>
      </div>

      <!-- Payment & Status -->
      <div class="detail-section">
        <h4>💳 Payment & Status</h4>
        <div class="info-row">
          <span>Payment Method</span>
          <span style="text-transform:capitalize;font-weight:600;"><?= sanitize($order['payment_method'] ?? '—') ?></span>
        </div>
        <div class="info-row">
          <span>Payment Status</span>
          <span style="font-weight:700;color:<?= $order['payment_status']==='paid'?'#16a34a':'#d97706' ?>;">
            <?= ucfirst($order['payment_status'] ?? '—') ?>
          </span>
        </div>
        <div class="info-row">
          <span>Order Status</span>
          <span class="badge" style="<?= $statusColors[$order['status']] ?? '' ?>"><?= ucfirst($order['status']) ?></span>
        </div>
        <?php if ($order['coupon_code']): ?>
        <div class="info-row"><span>Coupon</span><span style="font-weight:600;color:#7c3aed;"><?= sanitize($order['coupon_code']) ?></span></div>
        <?php endif; ?>
        <div class="info-row"><span>Order Date</span><span><?= date('M d, Y — h:i A', strtotime($order['created_at'])) ?></span></div>
      </div>
    </div>
  </div>

  <!-- Status Update Modal (for detail view) -->
  <div class="modal" id="statusModal">
    <div class="modal-box">
      <div style="font-size:1rem;font-weight:700;margin-bottom:20px;">Update Order #<?= sanitize($order['order_number']) ?></div>
      <div style="margin-bottom:14px;">
        <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:6px;">Order Status</label>
        <select id="modal_status" class="form-control" style="width:100%;">
          <?php foreach(['pending','processing','shipped','delivered','cancelled','refunded'] as $s): ?>
            <option value="<?=$s?>" <?=$order['status']===$s?'selected':''?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="margin-bottom:20px;">
        <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:6px;">Payment Status</label>
        <select id="modal_payment" class="form-control" style="width:100%;">
          <?php foreach(['pending','paid','failed','refunded'] as $s): ?>
            <option value="<?=$s?>" <?=$order['payment_status']===$s?'selected':''?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:flex;gap:10px;">
        <button class="btn btn-primary" onclick="saveStatus(<?= $order['id'] ?>)"><i class="fa fa-save"></i> Save</button>
        <button class="btn" onclick="document.getElementById('statusModal').classList.remove('open')">Cancel</button>
      </div>
    </div>
  </div>

  <?php else: ?>
  <!-- ══ ORDER LIST ══ -->
  <form style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;" method="get">
    <input type="text" name="s" class="form-control" placeholder="Search order # or customer…" value="<?= sanitize($search) ?>" style="flex:1;min-width:200px;max-width:300px;">
    <select name="status" class="form-control" onchange="this.form.submit()" style="max-width:180px;">
      <option value="">All Statuses</option>
      <?php foreach(['pending','processing','shipped','delivered','cancelled','refunded'] as $s): ?>
        <option value="<?=$s?>" <?=$statusFilter===$s?'selected':''?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">🔍 Search</button>
    <?php if($search||$statusFilter): ?><a href="orders.php" class="btn">✕ Clear</a><?php endif; ?>
  </form>

  <div class="card">
    <table>
      <thead>
        <tr><th>Order #</th><th>Customer</th><th>Email</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th>Payment</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php foreach ($orders as $o):
        $ic = $db->prepare("SELECT SUM(quantity) FROM order_items WHERE order_id=?");
        $ic->execute([$o['id']]);
        $ic = $ic->fetchColumn();
      ?>
      <tr>
        <td style="font-weight:700;font-size:.82rem;"><?= sanitize($o['order_number']) ?></td>
        <td style="font-weight:600;"><?= sanitize($o['user_name'] ?? 'Guest') ?></td>
        <td style="font-size:.8rem;color:var(--muted);"><?= sanitize($o['shipping_email'] ?? '—') ?></td>
        <td style="font-size:.8rem;color:var(--muted);white-space:nowrap;"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
        <td style="font-weight:600;"><?= $ic ?? 0 ?></td>
        <td style="font-weight:700;"><?= formatPrice($o['total']) ?></td>
        <td><span class="badge" style="<?= $statusColors[$o['status']] ?? '' ?>"><?= ucfirst($o['status']) ?></span></td>
        <td style="font-size:.82rem;font-weight:600;color:<?= $o['payment_status']==='paid'?'#16a34a':'#d97706' ?>;"><?= ucfirst($o['payment_status']) ?></td>
        <td>
          <div style="display:flex;gap:6px;">
            <a href="orders.php?view=<?= $o['id'] ?>" class="btn btn-sm btn-primary"><i class="fa fa-eye"></i> View</a>
            <button class="btn btn-sm" onclick="openModal(<?= $o['id'] ?>,'<?= $o['status'] ?>','<?= $o['payment_status'] ?>')"><i class="fa fa-edit"></i></button>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$orders): ?>
        <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--muted);">No orders found</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
  <div class="pagination">
    <?php for ($i=1; $i<=$totalPages; $i++): ?>
      <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>

  <!-- List Modal -->
  <div class="modal" id="statusModal">
    <div class="modal-box">
      <div style="font-size:1rem;font-weight:700;margin-bottom:20px;">Update Order Status</div>
      <input type="hidden" id="modal_order_id">
      <div style="margin-bottom:14px;">
        <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:6px;">Order Status</label>
        <select id="modal_status" class="form-control" style="width:100%;">
          <?php foreach(['pending','processing','shipped','delivered','cancelled','refunded'] as $s): ?>
            <option value="<?=$s?>"><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="margin-bottom:20px;">
        <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:6px;">Payment Status</label>
        <select id="modal_payment" class="form-control" style="width:100%;">
          <?php foreach(['pending','paid','failed','refunded'] as $s): ?>
            <option value="<?=$s?>"><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:flex;gap:10px;">
        <button class="btn btn-primary" onclick="saveStatus()"><i class="fa fa-save"></i> Save</button>
        <button class="btn" onclick="closeModal()">Cancel</button>
      </div>
    </div>
  </div>
  <?php endif; ?>

  </div><!-- /content -->
</div><!-- /main -->

<script>
function openModal(id, status, payment) {
  document.getElementById('modal_order_id').value = id;
  document.getElementById('modal_status').value   = status;
  document.getElementById('modal_payment').value  = payment;
  document.getElementById('statusModal').classList.add('open');
}
function closeModal() { document.getElementById('statusModal').classList.remove('open'); }
async function saveStatus(knownId) {
  const id      = knownId || document.getElementById('modal_order_id').value;
  const status  = document.getElementById('modal_status').value;
  const payment = document.getElementById('modal_payment').value;
  const fd = new FormData();
  fd.append('update_status','1'); fd.append('order_id',id); fd.append('status',status); fd.append('payment_status',payment);
  await fetch('orders.php', { method:'POST', body:fd });
  window.location.reload();
}
document.querySelectorAll('.modal').forEach(m => m.addEventListener('click', e => { if (e.target===m) m.classList.remove('open'); }));
</script>
</body></html>
